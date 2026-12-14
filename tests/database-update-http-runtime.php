<?php
declare(strict_types=1);

/**
 * Super Admin Database Update UI authenticated HTTP/MySQL runtime acceptance.
 * Runs repository migrations only against disposable CI MySQL.
 */
$root = dirname(__DIR__);
$host = getenv('DB_UPDATE_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('DB_UPDATE_TEST_DB_NAME') ?: 'database_update_http_test';
$user = getenv('DB_UPDATE_TEST_DB_USER') ?: 'root';
$password = getenv('DB_UPDATE_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name),
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$configDir = $root . '/config';
$configPath = $configDir . '/config.php';
$createdConfigDir = false;
if (!is_dir($configDir)) {
    if (!mkdir($configDir, 0755, true) && !is_dir($configDir)) throw new RuntimeException('Could not create isolated CI config directory.');
    $createdConfigDir = true;
}
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
$config = [
    'app_name' => 'Database Update HTTP CI',
    'base_url' => 'http://127.0.0.1:18784',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-database-update-' . getmypid() . '.log';

try {
    // Minimal auth schema first: the page must refuse migration before the complete base schema exists.
    $pdo->exec("CREATE TABLE admin_users (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('super_admin','admin','editor','accounts','reviewer') NOT NULL DEFAULT 'reviewer',
        status ENUM('active','disabled') NOT NULL DEFAULT 'active',
        last_login_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE admin_login_limits (
        bucket_hash CHAR(64) NOT NULL, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(bucket_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE audit_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        admin_user_id BIGINT UNSIGNED NULL,
        action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NULL,
        entity_id BIGINT UNSIGNED NULL, details_json JSON NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id),
        CONSTRAINT fk_db_update_audit_admin FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $superPassword = 'CI-DB-UPDATE-SUPER-' . bin2hex(random_bytes(10));
    $editorPassword = 'CI-DB-UPDATE-EDITOR-' . bin2hex(random_bytes(10));
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Database Super Admin', 'db-update-super@example.invalid', password_hash($superPassword, PASSWORD_DEFAULT), 'super_admin', 'active']);
    $superId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Database Editor', 'db-update-editor@example.invalid', password_hash($editorPassword, PASSWORD_DEFAULT), 'editor', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18784', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Database Update HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null): array {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $options = [
            'method' => $post === null ? 'GET' : 'POST',
            'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60,
            'header' => implode("\r\n", $headers),
        ];
        if ($post !== null) {
            $options['content'] = http_build_query($post);
            $options['header'] .= ($options['header'] !== '' ? "\r\n" : '') . 'Content-Type: application/x-www-form-urlencoded';
        }
        $body = @file_get_contents('http://127.0.0.1:18784/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        $nextCookies = $cookies;
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) $status = (int) $match[1];
            if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
                if ($match[2] === '' || strtolower($match[2]) === 'deleted') unset($nextCookies[$match[1]]);
                else $nextCookies[$match[1]] = $match[2];
            }
        }
        return ['status' => $status, 'body' => is_string($body) ? $body : '', 'headers' => $responseHeaders, 'cookies' => $nextCookies];
    };
    $csrf = static function (string $html): string {
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Database Update CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email, string $passwordValue) use ($request, $csrf): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $passwordValue,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Database Update login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18784/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Database Update HTTP server did not become ready.');

    $super = $login('db-update-super@example.invalid', $superPassword);
    $editor = $login('db-update-editor@example.invalid', $editorPassword);
    if ($request('/admin/database-update.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Database Update route was not redirected.');
    if ($request('/admin/database-update.php', $editor)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed Database Update.');

    $page = $request('/admin/database-update.php', $super);
    if ($page['status'] !== 200 || strpos($page['body'], 'নিরাপদ ডেটাবেজ আপডেট') === false) {
        throw new RuntimeException('Super Admin Database Update status page did not render.');
    }
    $token = $csrf($page['body']);
    $missingBase = $request('/admin/database-update.php', $super, ['csrf' => $token]);
    if ($missingBase['status'] !== 200
        || strpos($missingBase['body'], 'প্রাথমিক ডেটাবেজ স্কিমার প্রয়োজনীয় টেবিল অনুপস্থিত') === false
        || (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='schema_migrations'")->fetchColumn() !== 0) {
        throw new RuntimeException('Database Update did not refuse to run before the initial schema was complete.');
    }

    // Import the repository's documented initial schema, statement-by-statement, into this disposable DB.
    $schema = file_get_contents($root . '/database/schema.sql');
    if (!is_string($schema) || trim($schema) === '') throw new RuntimeException('Initial database/schema.sql is missing or empty.');
    $schema = preg_replace('/^\s*--.*$/m', '', $schema);
    foreach (array_filter(array_map('trim', explode(';', (string) $schema))) as $statement) $pdo->exec($statement);

    $sentinel = $pdo->prepare("INSERT INTO pages(slug,title_bn,title_en,body_bn,body_en,status,published_at) VALUES(?,?,?,?,?,'published',NOW())");
    $sentinel->execute(['ci-preserve-page','সংরক্ষিত CI পেজ','Preserved CI Page','সিন্থেটিক তথ্য','Synthetic content']);
    $sentinelNews = $pdo->prepare("INSERT INTO news_posts(slug,title_bn,title_en,body_bn,body_en,status,published_at,author_admin_id) VALUES(?,?,?,?,?,'published',NOW(),?)");
    $sentinelNews->execute(['ci-preserve-news','সংরক্ষিত CI সংবাদ','Preserved CI News','সিন্থেটিক সংবাদ','Synthetic news',$superId]);
    $beforePages = (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
    $beforeNews = (int) $pdo->query('SELECT COUNT(*) FROM news_posts')->fetchColumn();

    $page = $request('/admin/database-update.php', $super);
    if ($page['status'] !== 200) throw new RuntimeException('Database Update page failed after initial schema import.');
    $noCsrf = $request('/admin/database-update.php', $super, []);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') === false
        || (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='schema_migrations'")->fetchColumn() !== 0) {
        throw new RuntimeException('Database Update accepted a missing CSRF token or created migration state.');
    }

    $applied = $request('/admin/database-update.php', $super, ['csrf' => $csrf($page['body'])]);
    if ($applied['status'] !== 302 || strpos(implode("\n", $applied['headers']), 'Location: database-update.php?saved=1') === false) {
        throw new RuntimeException('Super Admin could not apply the allowlisted database migrations: HTTP ' . $applied['status'] . '; ' . substr(strip_tags($applied['body']), 0, 800));
    }
    $versions = $pdo->query('SELECT version,migration_name FROM schema_migrations ORDER BY version')->fetchAll();
    if (count($versions) !== 29 || $versions[0]['version'] !== '002' || $versions[count($versions)-1]['version'] !== '030') {
        throw new RuntimeException('Database Update did not track all 29 migration versions.');
    }
    $required = [
        'media_gallery','admin_login_limits','finance_adjustment_requests','donation_payment_channels',
        'campaigns','community_localities','household_support_cases','development_issues',
        'public_rate_limits','development_issue_status_history','development_issue_progress_updates',
        'development_issue_inspections','development_issue_evidence','household_verification_history',
        'community_support_status_history','audit_log_chain','audit_chain_state','chart_of_accounts',
        'journal_entries','journal_lines','notices','departments','committee_members',
        'admin_notifications','visitor_events','visitor_sessions','site_menu_items',
        'homepage_revisions','homepage_publication','homepage_publication_history',
        'media_gallery_usage','media_gallery_trash','backup_operations','backup_restore_tests',
        'locality_import_batches','locality_import_candidates',
    ];
    foreach ($required as $table) {
        $exists = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?");
        $exists->execute([$table]);
        if ((int) $exists->fetchColumn() !== 1) throw new RuntimeException('Database Update left a required table missing: ' . $table);
    }
    $wardCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code LIKE '%-W__'")->fetchColumn();
    $villageCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code LIKE 'GPR-VIL-%' OR code LIKE 'GPR-MUN-V%'")->fetchColumn();
    if ($wardCount < 99 || $villageCount < 335) throw new RuntimeException('Database Update did not complete locality seed migrations 008/009.');
    if ((int) $pdo->query("SELECT COUNT(*) FROM pages WHERE slug='ci-preserve-page'")->fetchColumn() !== 1
        || (int) $pdo->query("SELECT COUNT(*) FROM news_posts WHERE slug='ci-preserve-news'")->fetchColumn() !== 1
        || (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() !== $beforePages
        || (int) $pdo->query('SELECT COUNT(*) FROM news_posts')->fetchColumn() !== $beforeNews) {
        throw new RuntimeException('Database Update altered or removed pre-existing synthetic content records.');
    }
    $localityTypes = $pdo->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name='locality_type'")->fetchColumn();
    foreach (['division','district','upazila','city_corporation','mouza'] as $type) {
        if (strpos((string)$localityTypes, "'" . $type . "'") === false) throw new RuntimeException('Nationwide locality type missing after migration 029: ' . $type);
    }
    foreach (['source_publisher','source_record_key','dataset_version','verification_note'] as $column) {
        $exists = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name=?");
        $exists->execute([$column]);
        if ((int)$exists->fetchColumn() !== 1) throw new RuntimeException('Nationwide locality provenance column missing: ' . $column);
    }

    $chainCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_log_chain')->fetchColumn();
    $auditCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    if ($chainCount !== $auditCount) throw new RuntimeException('Database Update did not chain all audit records after migration 019.');

    $statusPage = $request('/admin/database-update.php?saved=1', $super);
    if ($statusPage['status'] !== 200 || strpos($statusPage['body'], 'ডেটাবেজ আপডেট প্রক্রিয়া সম্পন্ন হয়েছে') === false) {
        throw new RuntimeException('Database Update status page did not report a completed migration state.');
    }
    $replayToken = $csrf($statusPage['body']);
    $replayed = $request('/admin/database-update.php', $super, ['csrf' => $replayToken]);
    if ($replayed['status'] !== 302 || strpos(implode("\n", $replayed['headers']), 'Location: database-update.php?saved=1') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn() !== 29
        || (int) $pdo->query("SELECT COUNT(*) FROM pages WHERE slug='ci-preserve-page'")->fetchColumn() !== 1) {
        throw new RuntimeException('Database Update migration replay was not idempotent.');
    }

    echo "PASS: Database Update authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: Super Admin boundary, initial-schema guard, CSRF, 29 allowlisted migrations, locality import preview tables, locality seed counts, content preservation, audit chain and idempotent replay\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
