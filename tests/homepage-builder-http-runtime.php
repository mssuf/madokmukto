<?php
declare(strict_types=1);

/**
 * Isolated HTTP runtime acceptance for Homepage Builder and Admin SEO Settings.
 * Uses a disposable CI MySQL database and synthetic Admin accounts only.
 * Never points at production: all connection details come from CI-only env vars.
 */
$root = dirname(__DIR__);
$host = getenv('HOMEPAGE_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('HOMEPAGE_TEST_DB_PORT') ?: '3306';
$name = getenv('HOMEPAGE_TEST_DB_NAME') ?: 'homepage_builder_http_test';
$dbUser = getenv('HOMEPAGE_TEST_DB_USER') ?: 'root';
$dbPassword = getenv('HOMEPAGE_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
    $dbUser,
    $dbPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$configDir = $root . '/config';
$configPath = $configDir . '/config.php';
if (!is_dir($configDir)) mkdir($configDir, 0755, true);
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
$config = [
    'app_name' => 'Homepage Builder CI',
    'base_url' => 'http://127.0.0.1:18765',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $dbUser, 'password' => $dbPassword, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-homepage-http-' . getmypid() . '.log';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(32) NOT NULL DEFAULT 'reviewer', status VARCHAR(16) NOT NULL DEFAULT 'active',
        last_login_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_login_limits (
        bucket_hash CHAR(64) NOT NULL, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(bucket_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, admin_user_id BIGINT UNSIGNED NULL,
        action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NULL, entity_id BIGINT UNSIGNED NULL,
        details_json JSON NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_log_chain (
        audit_log_id BIGINT UNSIGNED NOT NULL, previous_hash CHAR(64) NOT NULL, entry_hash CHAR(64) NOT NULL,
        chained_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(audit_log_id), UNIQUE KEY uq_entry_hash(entry_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_chain_state (
        id TINYINT UNSIGNED NOT NULL, last_audit_log_id BIGINT UNSIGNED NULL, last_hash CHAR(64) NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(100) NOT NULL,
        setting_value TEXT NULL,
        PRIMARY KEY(setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $migration = file_get_contents($root . '/database/migrations/026_homepage_builder.sql');
    if (!is_string($migration) || trim($migration) === '') throw new RuntimeException('Migration 026 is unavailable.');
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) $pdo->exec($statement);
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) $pdo->exec($statement);

    $password = 'CI-only-' . bin2hex(random_bytes(18));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Draft Creator', 'creator@example.invalid', $hash, 'editor', 'active']);
    $creatorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Approver', 'approver@example.invalid', $hash, 'admin', 'active']);
    $approverId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Publisher', 'publisher@example.invalid', $hash, 'admin', 'active']);
    $publisherId = (int) $pdo->lastInsertId();

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18765', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated PHP HTTP server.');

    $request = static function (string $path, array $cookies = [], array $post = null): array {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $options = ['method' => $post === null ? 'GET' : 'POST', 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 8, 'header' => implode("\r\n", $headers)];
        if ($post !== null) {
            $body = http_build_query($post);
            $options['header'] .= ($options['header'] !== '' ? "\r\n" : '') . "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($body);
            $options['content'] = $body;
        }
        $context = stream_context_create(['http' => $options]);
        $body = @file_get_contents('http://127.0.0.1:18765/' . ltrim($path, '/'), false, $context);
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        $nextCookies = $cookies;
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) $status = (int) $match[1];
            if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
                if ($match[2] === '') unset($nextCookies[$match[1]]);
                else $nextCookies[$match[1]] = $match[2];
            }
        }
        return ['status' => $status, 'body' => is_string($body) ? $body : '', 'headers' => $responseHeaders, 'cookies' => $nextCookies];
    };
    $csrf = static function (string $html): string {
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $password): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login GET failed: HTTP ' . $page['status']);
        $token = $csrf($page['body']);
        $result = $request('/admin/index.php', $page['cookies'], ['csrf' => $token, 'email' => $email, 'password' => $password]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Admin login failed for ' . $email . ': HTTP ' . $result['status'] . '; response=' . substr(strip_tags($result['body']), 0, 500));
        }
        if (empty($result['cookies']['madokmukto_admin'])) throw new RuntimeException('Authenticated Admin session cookie was not issued.');
        return $result['cookies'];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        $probe = @file_get_contents('http://127.0.0.1:18765/admin/index.php');
        if (is_string($probe)) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated PHP HTTP server did not become ready.');

    $creatorCookies = $login('creator@example.invalid');
    $builder = $request('/admin/homepage-builder.php', $creatorCookies);
    if ($builder['status'] !== 200 || strpos($builder['body'], 'Homepage Content & Section Control') === false) {
        throw new RuntimeException('Authenticated Homepage Builder GET failed: HTTP ' . $builder['status']);
    }
    $token = $csrf($builder['body']);
    $draft = $request('/admin/homepage-builder.php', $creatorCookies, [
        'csrf' => $token, 'action' => 'save_draft', 'sections' => ['hero' => '1'],
    ]);
    if ($draft['status'] !== 302 || strpos(implode("\n", $draft['headers']), 'homepage-builder.php?saved=1') === false) {
        throw new RuntimeException('Homepage Builder draft POST failed: HTTP ' . $draft['status']);
    }
    $revision = $pdo->query("SELECT id, revision_no, status, created_by FROM homepage_revisions ORDER BY id DESC LIMIT 1")->fetch();
    if (!$revision || $revision['status'] !== 'draft' || (int) $revision['created_by'] !== $creatorId) {
        throw new RuntimeException('Draft CRUD did not persist with the expected creator.');
    }

    $approverCookies = $login('approver@example.invalid');
    $approvalPage = $request('/admin/homepage-builder.php', $approverCookies);
    $approveToken = $csrf($approvalPage['body']);
    $approved = $request('/admin/homepage-builder.php', $approverCookies, [
        'csrf' => $approveToken, 'action' => 'approve', 'revision_id' => (string) $revision['id'],
    ]);
    if ($approved['status'] !== 302) throw new RuntimeException('Maker-checker approval POST failed: HTTP ' . $approved['status']);
    $approvedRow = $pdo->query('SELECT status, approved_by FROM homepage_revisions WHERE id=' . (int) $revision['id'])->fetch();
    if (!$approvedRow || $approvedRow['status'] !== 'approved' || (int) $approvedRow['approved_by'] !== $approverId) {
        throw new RuntimeException('Approval actor/status did not persist.');
    }

    $publisherCookies = $login('publisher@example.invalid');
    $publishPage = $request('/admin/homepage-builder.php', $publisherCookies);
    $publishToken = $csrf($publishPage['body']);
    $published = $request('/admin/homepage-builder.php', $publisherCookies, [
        'csrf' => $publishToken, 'action' => 'publish', 'revision_id' => (string) $revision['id'],
    ]);
    if ($published['status'] !== 302) {
        $message = '';
        if (preg_match('/<div class="hb-alert error"[^>]*>(.*?)<\\/div>/s', $published['body'], $alert)) {
            $message = trim(html_entity_decode(strip_tags($alert[1]), ENT_QUOTES, 'UTF-8'));
        }
        throw new RuntimeException('Publication POST failed: HTTP ' . $published['status'] . '; application_error=' . ($message !== '' ? $message : 'not rendered') . '; response=' . substr(strip_tags($published['body']), 0, 900));
    }
    $pointer = (int) $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1')->fetchColumn();
    $history = (int) $pdo->query("SELECT COUNT(*) FROM homepage_publication_history WHERE revision_id=" . (int) $revision['id'] . " AND action='publish'")->fetchColumn();
    if ($pointer !== (int) $revision['id'] || $history !== 1) throw new RuntimeException('Publication pointer/history did not persist.');

    $preview = $request('/index.php?homepage_preview=' . (int) $revision['id'] . '&lang=bn', $publisherCookies);
    if ($preview['status'] !== 200 || strpos($preview['body'], 'মাদকমুক্ত ফাউন্ডেশন') === false) {
        throw new RuntimeException('Authenticated public Homepage Preview HTTP request failed: HTTP ' . $preview['status']);
    }
    // Exercise the real Admin rollback action, followed by separate approval and publication.
    $rollbackPage = $request('/admin/homepage-builder.php', $creatorCookies);
    $rollbackToken = $csrf($rollbackPage['body']);
    $rollbackResponse = $request('/admin/homepage-builder.php', $creatorCookies, [
        'csrf' => $rollbackToken, 'action' => 'rollback', 'revision_id' => (string) $revision['id'],
    ]);
    if ($rollbackResponse['status'] !== 302) throw new RuntimeException('Rollback draft POST failed: HTTP ' . $rollbackResponse['status']);
    $rollback = $pdo->query('SELECT id,revision_no,status,created_by,source_revision_id FROM homepage_revisions ORDER BY id DESC LIMIT 1')->fetch();
    if (!$rollback || $rollback['status'] !== 'draft'
        || (int) $rollback['created_by'] !== $creatorId
        || (int) $rollback['source_revision_id'] !== (int) $revision['id']) {
        throw new RuntimeException('Rollback draft provenance did not persist.');
    }

    $rollbackApprovalPage = $request('/admin/homepage-builder.php', $approverCookies);
    $rollbackApproveToken = $csrf($rollbackApprovalPage['body']);
    $rollbackApproved = $request('/admin/homepage-builder.php', $approverCookies, [
        'csrf' => $rollbackApproveToken, 'action' => 'approve', 'revision_id' => (string) $rollback['id'],
    ]);
    if ($rollbackApproved['status'] !== 302) throw new RuntimeException('Rollback maker-checker approval failed: HTTP ' . $rollbackApproved['status']);
    $rollbackPublisherPage = $request('/admin/homepage-builder.php', $publisherCookies);
    $rollbackPublishToken = $csrf($rollbackPublisherPage['body']);
    $rollbackPublished = $request('/admin/homepage-builder.php', $publisherCookies, [
        'csrf' => $rollbackPublishToken, 'action' => 'publish', 'revision_id' => (string) $rollback['id'],
    ]);
    if ($rollbackPublished['status'] !== 302) throw new RuntimeException('Rollback publication POST failed: HTTP ' . $rollbackPublished['status']);
    $rollbackPointer = (int) $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1')->fetchColumn();
    $rollbackHistoryCount = (int) $pdo->query("SELECT COUNT(*) FROM homepage_publication_history WHERE revision_id=" . (int) $rollback['id'] . " AND previous_revision_id=" . (int) $revision['id'] . " AND action='rollback_publish'")->fetchColumn();
    if ($rollbackPointer !== (int) $rollback['id'] || $rollbackHistoryCount !== 1) {
        throw new RuntimeException('Rollback publication pointer/history did not persist atomically.');
    }
    $rollbackPreview = $request('/index.php?homepage_preview=' . (int) $rollback['id'] . '&lang=en', $publisherCookies);
    if ($rollbackPreview['status'] !== 200 || strpos($rollbackPreview['body'], 'Building a drug-free society') === false) {
        throw new RuntimeException('Rollback revision authenticated preview failed: HTTP ' . $rollbackPreview['status']);
    }

    // SEO Settings: role denial, authenticated read, markup rejection, audited save and public metadata.
    $seoDenied = $request('/admin/seo-settings.php', $creatorCookies);
    if ($seoDenied['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed SEO Settings: HTTP ' . $seoDenied['status']);
    $seoPage = $request('/admin/seo-settings.php', $publisherCookies);
    if ($seoPage['status'] !== 200 || strpos($seoPage['body'], 'SEO সেটিংস') === false) {
        throw new RuntimeException('Authorized SEO Settings GET failed: HTTP ' . $seoPage['status']);
    }
    $seoToken = $csrf($seoPage['body']);
    $seoInvalid = $request('/admin/seo-settings.php', $publisherCookies, [
        'csrf' => $seoToken,
        'seo_title_bn' => '<script>bad</script>',
        'seo_title_en' => 'Invalid markup title',
        'seo_description_bn' => 'Invalid description',
        'seo_description_en' => 'Invalid description',
    ]);
    if ($seoInvalid['status'] !== 200 || strpos($seoInvalid['body'], 'HTML চিহ্ন ব্যবহার করা যাবে না') === false) {
        throw new RuntimeException('SEO Settings accepted HTML markup or failed to report validation: HTTP ' . $seoInvalid['status']);
    }
    $seoToken = $csrf($seoInvalid['body']);
    $seoSaved = $request('/admin/seo-settings.php', $publisherCookies, [
        'csrf' => $seoToken,
        'seo_title_bn' => 'SEO QA বাংলা শিরোনাম',
        'seo_title_en' => 'SEO QA English title',
        'seo_description_bn' => 'SEO QA বাংলা বিবরণ—যুব উন্নয়ন ও শিক্ষা।',
        'seo_description_en' => 'SEO QA English description for youth development and education.',
    ]);
    if ($seoSaved['status'] !== 200 || strpos($seoSaved['body'], 'SEO সেটিংস সংরক্ষিত হয়েছে') === false) {
        throw new RuntimeException('SEO Settings save failed: HTTP ' . $seoSaved['status']);
    }
    $seoRows = $pdo->query("SELECT setting_key,setting_value FROM site_settings WHERE setting_key LIKE 'seo_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (($seoRows['seo_title_bn'] ?? '') !== 'SEO QA বাংলা শিরোনাম'
        || ($seoRows['seo_title_en'] ?? '') !== 'SEO QA English title'
        || ($seoRows['seo_description_bn'] ?? '') !== 'SEO QA বাংলা বিবরণ—যুব উন্নয়ন ও শিক্ষা.'
        || ($seoRows['seo_description_en'] ?? '') !== 'SEO QA English description for youth development and education.') {
        throw new RuntimeException('SEO Settings values did not persist exactly.');
    }
    $publicBn = $request('/index.php?lang=bn', $publisherCookies);
    if ($publicBn['status'] !== 200 || strpos($publicBn['body'], '<title>SEO QA বাংলা শিরোনাম</title>') === false
        || strpos($publicBn['body'], 'name="description" content="SEO QA বাংলা বিবরণ—যুব উন্নয়ন ও শিক্ষা।"') === false) {
        throw new RuntimeException('Bengali homepage SEO metadata did not render from saved settings.');
    }
    $publicEn = $request('/index.php?lang=en', $publisherCookies);
    if ($publicEn['status'] !== 200 || strpos($publicEn['body'], '<title>SEO QA English title</title>') === false
        || strpos($publicEn['body'], 'name="description" content="SEO QA English description for youth development and education."') === false) {
        throw new RuntimeException('English homepage SEO metadata did not render from saved settings.');
    }

    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('admin_login','homepage_revision_created','homepage_revision_approved','homepage_revision_published','homepage_rollback_draft_created','website_seo_settings_updated')")->fetchColumn();
    if ($auditCount < 9) throw new RuntimeException('Expected login, publication and rollback audit events were not persisted.');

    echo "PASS: isolated HTTP login/session, Homepage Builder publish/preview/rollback, SEO role denial, CSRF-protected validation/save, bilingual public metadata rendering and audit events.\n";
} finally {
    if (is_resource($server)) proc_terminate($server);
    if (is_file($configPath)) unlink($configPath);
    if (is_file($logPath)) unlink($logPath);
}
