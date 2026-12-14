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

    $galleryMigration = file_get_contents($root . '/database/migrations/002_media_gallery.sql');
    if (!is_string($galleryMigration) || trim($galleryMigration) === '') throw new RuntimeException('Migration 002 is unavailable.');
    $galleryStatements = array_filter(array_map('trim', explode(';', preg_replace('/^\\s*--.*$/m', '', $galleryMigration))));
    foreach ($galleryStatements as $galleryStatement) $pdo->exec($galleryStatement);
    // Exact replay must be safe and must not duplicate usage references.
    foreach ($galleryStatements as $galleryStatement) $pdo->exec($galleryStatement);
    $lifecycleTables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('media_gallery_usage','media_gallery_trash')")->fetchColumn();
    $pdo->exec("INSERT INTO media_gallery (title_bn,file_path,status) VALUES ('Legacy published seed','uploads/gallery/legacy-seed.png','published')");
    $legacyGallerySeedId = (int) $pdo->lastInsertId();
    $lifecycleMigration = file_get_contents($root . '/database/migrations/027_media_library_usage_and_trash.sql');
    if (!is_string($lifecycleMigration) || trim($lifecycleMigration) === '') throw new RuntimeException('Migration 027 is unavailable.');
    $lifecycleStatements = array_filter(array_map('trim', explode(';', preg_replace('/^\\s*--.*$/m', '', $lifecycleMigration))));
    foreach ($lifecycleStatements as $lifecycleStatement) $pdo->exec($lifecycleStatement);
    foreach ($lifecycleStatements as $lifecycleStatement) $pdo->exec($lifecycleStatement);
    $lifecycleTables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('media_gallery_usage','media_gallery_trash')")->fetchColumn();
    if ($lifecycleTables !== 2) throw new RuntimeException('Migration 027 lifecycle tables are missing after replay.');
    $seedUsage = $pdo->prepare("SELECT COUNT(*) FROM media_gallery_usage WHERE media_id=? AND usage_type='homepage_gallery' AND usage_key='published-feed'");
    $seedUsage->execute([$legacyGallerySeedId]);
    if ((int) $seedUsage->fetchColumn() !== 1) throw new RuntimeException('Migration 027 did not register pre-existing published Gallery usage.');

    $backupMigration = file_get_contents($root . '/database/migrations/028_backup_operations.sql');
    if (!is_string($backupMigration) || trim($backupMigration) === '') throw new RuntimeException('Migration 028 is unavailable.');
    $backupStatements = array_filter(array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', $backupMigration))));
    foreach ($backupStatements as $backupStatement) $pdo->exec($backupStatement);
    foreach ($backupStatements as $backupStatement) $pdo->exec($backupStatement);
    $backupTables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('backup_operations','backup_restore_tests')")->fetchColumn();
    if ($backupTables !== 2) throw new RuntimeException('Migration 028 backup tables are missing after exact replay.');




    $password = 'CI-only-' . bin2hex(random_bytes(18));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Draft Creator', 'creator@example.invalid', $hash, 'editor', 'active']);
    $creatorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Approver', 'approver@example.invalid', $hash, 'admin', 'active']);
    $approverId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Publisher', 'publisher@example.invalid', $hash, 'admin', 'active']);
    $publisherId = (int) $pdo->lastInsertId();
    $insert->execute(['CI System Health Super Admin', 'health-super@example.invalid', $hash, 'super_admin', 'active']);
    $healthSuperAdminId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Gallery Reviewer', 'gallery-reviewer@example.invalid', $hash, 'reviewer', 'active']);
    $galleryReviewerId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Gallery Accounts', 'gallery-accounts@example.invalid', $hash, 'accounts', 'active']);
    $galleryAccountsId = (int) $pdo->lastInsertId();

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
    $multipartRequest = static function (string $path, array $cookies, array $post, string $filePath, string $fileName, string $mime): array {
        $boundary = '---------------------------' . bin2hex(random_bytes(12));
        $body = '';
        foreach ($post as $key => $value) {
            $body .= '--' . $boundary . "\r\n";
            $body .= 'Content-Disposition: form-data; name="' . $key . '"' . "\r\n\r\n";
            $body .= (string) $value . "\r\n";
        }
        $bytes = file_get_contents($filePath);
        if (!is_string($bytes)) throw new RuntimeException('Could not read multipart fixture.');
        $body .= '--' . $boundary . "\r\n";
        $body .= 'Content-Disposition: form-data; name="image"; filename="' . basename($fileName) . '"' . "\r\n";
        $body .= 'Content-Type: ' . $mime . "\r\n\r\n";
        $body .= $bytes . "\r\n";
        $body .= '--' . $boundary . "--\r\n";
        $pairs = [];
        foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
        $headers = 'Content-Type: multipart/form-data; boundary=' . $boundary . "\r\n"
            . 'Content-Length: ' . strlen($body);
        if ($pairs) $headers .= "\r\n" . 'Cookie: ' . implode('; ', $pairs);
        $context = stream_context_create(['http' => [
            'method' => 'POST', 'ignore_errors' => true, 'follow_location' => 0,
            'max_redirects' => 0, 'timeout' => 8, 'header' => $headers, 'content' => $body,
        ]]);
        $response = @file_get_contents('http://127.0.0.1:18765/' . ltrim($path, '/'), false, $context);
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) $status = (int) $match[1];
        }
        return ['status' => $status, 'body' => is_string($response) ? $response : '', 'headers' => $responseHeaders];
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

    // System Health: enforce role boundary and exercise the real authenticated read-only page.
    $creatorCookies = $login('creator@example.invalid');
    $galleryReviewerCookies = $login('gallery-reviewer@example.invalid');
    $galleryRoleDenied = $request('/admin/gallery.php', $galleryReviewerCookies);
    if ($galleryRoleDenied['status'] !== 403) throw new RuntimeException('Reviewer unexpectedly accessed Media Library: HTTP ' . $galleryRoleDenied['status']);
    $galleryAccountsCookies = $login('gallery-accounts@example.invalid');
    $galleryAccountsDenied = $request('/admin/gallery.php', $galleryAccountsCookies);
    if ($galleryAccountsDenied['status'] !== 403) throw new RuntimeException('Accounts role unexpectedly accessed Media Library: HTTP ' . $galleryAccountsDenied['status']);
    if ($request('/admin/gallery.php')['status'] !== 302) throw new RuntimeException('Unauthenticated request unexpectedly accessed Media Library.');
    foreach (['approver@example.invalid', 'health-super@example.invalid'] as $allowedGalleryEmail) {
        $allowedGalleryCookies = $login($allowedGalleryEmail);
        if ($request('/admin/gallery.php', $allowedGalleryCookies)['status'] !== 200) {
            throw new RuntimeException('Allowed role could not access Media Library: ' . $allowedGalleryEmail);
        }
    }
    $healthDenied = $request('/admin/system-health.php', $creatorCookies);
    if ($healthDenied['status'] !== 403) {
        throw new RuntimeException('Editor unexpectedly accessed System Health: HTTP ' . $healthDenied['status']);
    }
    $healthSuperCookies = $login('health-super@example.invalid');
    $healthPage = $request('/admin/system-health.php', $healthSuperCookies);
    if ($healthPage['status'] !== 200 || strpos($healthPage['body'], 'সিস্টেম স্বাস্থ্য ও প্রস্তুতি') === false
        || strpos($healthPage['body'], '11/11 টেবিল পাওয়া গেছে') === false) {
        throw new RuntimeException('Super Admin System Health runtime check failed: HTTP ' . $healthPage['status'] . '; body=' . substr(strip_tags($healthPage['body']), 0, 700));
    }
    // Backup Operations: Super Admin only; synthetic inventory and isolated restore evidence only.
    $backupDenied = $request('/admin/backup-operations.php', $creatorCookies);
    if ($backupDenied['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed Backup Operations: HTTP ' . $backupDenied['status']);
    $backupPage = $request('/admin/backup-operations.php', $healthSuperCookies);
    if ($backupPage['status'] !== 200 || strpos($backupPage['body'], 'Backup ও Restore Management') === false
        || strpos($backupPage['body'], 'HostNin backup job চালায় না') === false) {
        throw new RuntimeException('Super Admin Backup Operations page failed: HTTP ' . $backupPage['status']);
    }
    $backupToken = $csrf($backupPage['body']);
    $checksum = str_repeat('a', 64);
    $backupPost = $request('/admin/backup-operations.php', $healthSuperCookies, [
        'csrf'=>$backupToken,'action'=>'record_backup','backup_type'=>'full','storage_location'=>'encrypted_offsite',
        'completed_at'=>date('Y-m-d\\TH:i'),'retention_until'=>date('Y-m-d',strtotime('+30 days')),
        'archive_size_bytes'=>'123456','checksum_sha256'=>$checksum,
        'includes_database'=>'1','includes_application_files'=>'1','includes_uploads'=>'1',
        'includes_private_evidence'=>'1','includes_server_config'=>'1','is_encrypted'=>'1','is_offsite'=>'1',
        'operator_notes'=>'CI synthetic backup inventory record'
    ]);
    if ($backupPost['status'] !== 302) throw new RuntimeException('Backup inventory POST failed: HTTP ' . $backupPost['status'] . '; ' . substr(strip_tags($backupPost['body']),0,500));
    $backupId = (int)$pdo->query("SELECT id FROM backup_operations ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($backupId < 1) throw new RuntimeException('Backup inventory record was not persisted.');
    $backupPage = $request('/admin/backup-operations.php', $healthSuperCookies);
    $verifyPost = $request('/admin/backup-operations.php', $healthSuperCookies, [
        'csrf'=>$csrf($backupPage['body']),'action'=>'verify_backup','backup_id'=>(string)$backupId
    ]);
    if ($verifyPost['status'] !== 302 || $pdo->query('SELECT status FROM backup_operations WHERE id=' . $backupId)->fetchColumn() !== 'verified') {
        throw new RuntimeException('Full backup verification workflow did not persist verified status.');
    }

    // Database-only and files-only records must use their own required coverage.
    $typeSpecificBackupIds = [];
    $typeSpecificCoverage = [
        'database' => [
            'includes_database' => '1',
        ],
        'files' => [
            'includes_application_files' => '1',
            'includes_uploads' => '1',
            'includes_private_evidence' => '1',
            'includes_server_config' => '1',
        ],
    ];
    foreach ($typeSpecificCoverage as $backupType => $coverageFields) {
        $backupPage = $request('/admin/backup-operations.php', $healthSuperCookies);
        $backupFields = [
            'csrf' => $csrf($backupPage['body']),
            'action' => 'record_backup',
            'backup_type' => $backupType,
            'storage_location' => 'encrypted_offsite',
            'completed_at' => date('Y-m-d\\TH:i'),
            'archive_size_bytes' => '654321',
            'checksum_sha256' => str_repeat('b', 64),
            'is_encrypted' => '1',
            'is_offsite' => '1',
            'operator_notes' => 'CI synthetic ' . $backupType . ' backup coverage record',
        ] + $coverageFields;
        $typePost = $request('/admin/backup-operations.php', $healthSuperCookies, $backupFields);
        if ($typePost['status'] !== 302) {
            throw new RuntimeException(ucfirst($backupType) . ' backup inventory POST failed: HTTP ' . $typePost['status']);
        }
        $typeId = (int) $pdo->query("SELECT id FROM backup_operations WHERE backup_type=" . $pdo->quote($backupType) . " ORDER BY id DESC LIMIT 1")->fetchColumn();
        if ($typeId < 1) throw new RuntimeException(ucfirst($backupType) . ' backup record was not persisted.');
        $typePage = $request('/admin/backup-operations.php', $healthSuperCookies);
        $typeVerify = $request('/admin/backup-operations.php', $healthSuperCookies, [
            'csrf' => $csrf($typePage['body']),
            'action' => 'verify_backup',
            'backup_id' => (string) $typeId,
        ]);
        if ($typeVerify['status'] !== 302 || $pdo->query('SELECT status FROM backup_operations WHERE id=' . $typeId)->fetchColumn() !== 'verified') {
            throw new RuntimeException(ucfirst($backupType) . ' backup type-specific coverage verification failed.');
        }
        $typeSpecificBackupIds[] = $typeId;
    }

    $backupPage = $request('/admin/backup-operations.php', $healthSuperCookies);
    $restorePost = $request('/admin/backup-operations.php', $healthSuperCookies, [
        'csrf'=>$csrf($backupPage['body']),'action'=>'record_restore_test','backup_id'=>(string)$backupId,
        'environment_type'=>'isolated_staging','tested_at'=>date('Y-m-d\\TH:i'),'result'=>'passed',
        'test_summary'=>'CI synthetic isolated staging restore acceptance passed.'
    ]);
    if ($restorePost['status'] !== 302) throw new RuntimeException('Restore rehearsal evidence POST failed: HTTP ' . $restorePost['status']);
    if ((int)$pdo->query('SELECT COUNT(*) FROM backup_restore_tests WHERE backup_id=' . $backupId . " AND result='passed'")->fetchColumn() !== 1) {
        throw new RuntimeException('Restore rehearsal evidence was not persisted.');
    }
    $backupAudit = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('backup_inventory_recorded','backup_inventory_verified','backup_restore_test_recorded')")->fetchColumn();
    if ($backupAudit !== 7) throw new RuntimeException('Backup inventory, type-specific verification and restore test audit events missing; found ' . $backupAudit . '.');        $healthHeaders = implode("\\n", $healthPage['headers']);
    if (stripos($healthHeaders, 'Cache-Control: private, no-store') === false
        || stripos($healthHeaders, 'X-Content-Type-Options: nosniff') === false) {
        throw new RuntimeException('System Health security response headers are missing.');
    }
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
        || ($seoRows['seo_description_bn'] ?? '') !== 'SEO QA বাংলা বিবরণ—যুব উন্নয়ন ও শিক্ষা।'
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

    // Existing Media Gallery: multipart upload, status lifecycle, public-query visibility and deletion cleanup.
    $galleryPage = $request('/admin/gallery.php', $creatorCookies);
    if ($galleryPage['status'] !== 200 || strpos($galleryPage['body'], 'ছবি ও মিডিয়া গ্যালারি') === false) {
        throw new RuntimeException('Authorized Media Gallery GET failed: HTTP ' . $galleryPage['status']);
    }
    $galleryToken = $csrf($galleryPage['body']);
    $galleryFixture = sys_get_temp_dir() . '/madokmukto-gallery-' . bin2hex(random_bytes(6)) . '.png';
    $galleryPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jK6sAAAAASUVORK5CYII=', true);
    if (!is_string($galleryPng) || file_put_contents($galleryFixture, $galleryPng) === false) {
        throw new RuntimeException('Could not create Media Gallery PNG fixture.');
    }
    try {
        $galleryUpload = $multipartRequest('/admin/gallery.php', $creatorCookies, [
            'csrf' => $galleryToken, 'title_bn' => 'Gallery QA ছবি', 'title_en' => 'Gallery QA image',
            'alt_text' => 'Synthetic CI image', 'status' => 'draft',
        ], $galleryFixture, 'gallery-qa.png', 'image/png');
        if ($galleryUpload['status'] !== 302) {
            throw new RuntimeException('Media Gallery multipart upload failed: HTTP ' . $galleryUpload['status'] . '; response=' . substr(strip_tags($galleryUpload['body']), 0, 600));
        }
        $galleryRow = $pdo->query("SELECT id,file_path,status FROM media_gallery WHERE title_bn='Gallery QA ছবি' ORDER BY id DESC LIMIT 1")->fetch();
        if (!$galleryRow || $galleryRow['status'] !== 'draft') throw new RuntimeException('Media Gallery upload row did not persist as draft.');
        $galleryStoredFile = $root . '/' . $galleryRow['file_path'];
        if (!is_file($galleryStoredFile)) throw new RuntimeException('Media Gallery uploaded file was not stored.');
        if (!is_file($root . '/uploads/gallery/.htaccess')) throw new RuntimeException('Media Gallery executable-file protection was not created.');

        // Metadata edit must validate CSRF, preserve the original file, and audit the change.
        $galleryPage = $request('/admin/gallery.php', $creatorCookies);
        $editToken = $csrf($galleryPage['body']);
        $badCsrfEdit = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => 'invalid-token', 'action' => 'edit', 'id' => (string) $galleryRow['id'],
            'title_bn' => 'Forged title', 'title_en' => 'Forged title', 'alt_text' => 'Forged alt',
        ]);
        if ($badCsrfEdit['status'] !== 200 || strpos($badCsrfEdit['body'], 'সেশন যাচাই হয়নি') === false) {
            throw new RuntimeException('Media Gallery accepted an edit without a valid CSRF token.');
        }
        $unchangedTitle = $pdo->query('SELECT title_bn FROM media_gallery WHERE id=' . (int) $galleryRow['id'])->fetchColumn();
        if ($unchangedTitle !== 'Gallery QA ছবি') throw new RuntimeException('Invalid CSRF edit changed Media Gallery metadata.');
        $galleryEdited = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => $editToken, 'action' => 'edit', 'id' => (string) $galleryRow['id'],
            'title_bn' => 'Gallery QA সম্পাদিত', 'title_en' => 'Gallery QA edited',
            'alt_text' => 'Edited synthetic CI image',
        ]);
        if ($galleryEdited['status'] !== 302) throw new RuntimeException('Media Gallery metadata edit failed: HTTP ' . $galleryEdited['status']);
        $editedRow = $pdo->query('SELECT title_bn,title_en,alt_text,file_path FROM media_gallery WHERE id=' . (int) $galleryRow['id'])->fetch();
        if (!$editedRow || $editedRow['title_bn'] !== 'Gallery QA সম্পাদিত'
            || $editedRow['title_en'] !== 'Gallery QA edited'
            || $editedRow['alt_text'] !== 'Edited synthetic CI image'
            || $editedRow['file_path'] !== $galleryRow['file_path'] || !is_file($galleryStoredFile)) {
            throw new RuntimeException('Media Gallery metadata edit did not persist safely or changed the stored file.');
        }

        $galleryPage = $request('/admin/gallery.php', $creatorCookies);
        $galleryToken = $csrf($galleryPage['body']);
        $galleryPublished = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => $galleryToken, 'action' => 'status', 'id' => (string) $galleryRow['id'], 'status' => 'published',
        ]);
        if ($galleryPublished['status'] !== 302) throw new RuntimeException('Media Gallery publish status POST failed: HTTP ' . $galleryPublished['status']);
        $publicGalleryRows = $pdo->query("SELECT id,file_path FROM media_gallery WHERE status='published' ORDER BY id DESC LIMIT 6")->fetchAll();
        $publicContainsGallery = false;
        foreach ($publicGalleryRows as $publicGalleryRow) {
            if ((int) $publicGalleryRow['id'] === (int) $galleryRow['id']) $publicContainsGallery = true;
        }
        if (!$publicContainsGallery) throw new RuntimeException('Published-only public gallery query omitted the published image.');

        $usageCount = (int) $pdo->query("SELECT COUNT(*) FROM media_gallery_usage WHERE media_id=" . (int) $galleryRow['id'] . " AND usage_type='homepage_gallery' AND usage_key='published-feed'")->fetchColumn();
        if ($usageCount !== 1) throw new RuntimeException('Published Gallery image did not register Homepage usage.');

        // A referenced published image must not enter trash until it is archived.
        $galleryPage = $request('/admin/gallery.php', $creatorCookies);
        $blockedTrash = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => $csrf($galleryPage['body']), 'action' => 'trash', 'id' => (string) $galleryRow['id'],
        ]);
        if ($blockedTrash['status'] !== 200 || strpos($blockedTrash['body'], 'এখনো ব্যবহৃত হচ্ছে') === false) {
            throw new RuntimeException('Media Gallery allowed trashing an image while it is still referenced.');
        }
        $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM media_gallery_trash WHERE media_id=' . (int) $galleryRow['id'])->fetchColumn();
        if ($trashCount !== 0) throw new RuntimeException('Referenced image unexpectedly entered trash.');

        // Archiving removes the Homepage feed reference; only then can the image be trashed.
        $galleryPage = $request('/admin/gallery.php', $creatorCookies);
        $galleryArchived = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => $csrf($galleryPage['body']), 'action' => 'status', 'id' => (string) $galleryRow['id'], 'status' => 'archived',
        ]);
        if ($galleryArchived['status'] !== 302) throw new RuntimeException('Media Gallery archive status POST failed: HTTP ' . $galleryArchived['status']);
        $usageCount = (int) $pdo->query('SELECT COUNT(*) FROM media_gallery_usage WHERE media_id=' . (int) $galleryRow['id'])->fetchColumn();
        if ($usageCount !== 0) throw new RuntimeException('Archiving did not release Homepage usage reference.');

        // A forged image MIME header must not bypass finfo/getimagesize validation.
        $badFixture = sys_get_temp_dir() . '/madokmukto-gallery-invalid-' . bin2hex(random_bytes(6)) . '.png';
        file_put_contents($badFixture, 'not an image');
        try {
            $galleryPage = $request('/admin/gallery.php', $creatorCookies);
            $badUpload = $multipartRequest('/admin/gallery.php', $creatorCookies, [
                'csrf' => $csrf($galleryPage['body']), 'title_bn' => 'Invalid image', 'status' => 'draft',
            ], $badFixture, 'spoofed.png', 'image/png');
            if ($badUpload['status'] !== 200 || strpos($badUpload['body'], 'ছবির') === false) {
                throw new RuntimeException('Media Gallery accepted or mishandled a spoofed image upload.');
            }
            $badCount = (int) $pdo->query("SELECT COUNT(*) FROM media_gallery WHERE title_bn='Invalid image'")->fetchColumn();
            if ($badCount !== 0) throw new RuntimeException('Invalid Media Gallery image created a database row.');
        } finally {
            if (is_file($badFixture)) unlink($badFixture);
        }

        $galleryPage = $request('/admin/gallery.php', $creatorCookies);
        $galleryTrashed = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => $csrf($galleryPage['body']), 'action' => 'trash', 'id' => (string) $galleryRow['id'],
        ]);
        if ($galleryTrashed['status'] !== 302) throw new RuntimeException('Media Gallery trash POST failed: HTTP ' . $galleryTrashed['status']);
        if (!is_file($galleryStoredFile)) throw new RuntimeException('Media Gallery trash unexpectedly removed the stored file.');
        $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM media_gallery_trash WHERE media_id=' . (int) $galleryRow['id'])->fetchColumn();
        if ($trashCount !== 1) throw new RuntimeException('Media Gallery trash record did not persist.');
        $publicGalleryRows = $pdo->query("SELECT g.id FROM media_gallery g WHERE g.status='published' AND NOT EXISTS (SELECT 1 FROM media_gallery_trash t WHERE t.media_id=g.id) ORDER BY g.id DESC LIMIT 6")->fetchAll();
        foreach ($publicGalleryRows as $publicGalleryRow) {
            if ((int) $publicGalleryRow['id'] === (int) $galleryRow['id']) throw new RuntimeException('Trashed image remained in the public Homepage Gallery query.');
        }

        $galleryPage = $request('/admin/gallery.php', $creatorCookies);
        $galleryRestored = $request('/admin/gallery.php', $creatorCookies, [
            'csrf' => $csrf($galleryPage['body']), 'action' => 'restore', 'id' => (string) $galleryRow['id'],
        ]);
        if ($galleryRestored['status'] !== 302) throw new RuntimeException('Media Gallery restore POST failed: HTTP ' . $galleryRestored['status']);
        $restored = $pdo->query('SELECT status FROM media_gallery WHERE id=' . (int) $galleryRow['id'])->fetchColumn();
        if ($restored !== 'draft' || !is_file($galleryStoredFile)) throw new RuntimeException('Media Gallery restore did not retain file and return it as draft.');
        $trashCount = (int) $pdo->query('SELECT COUNT(*) FROM media_gallery_trash WHERE media_id=' . (int) $galleryRow['id'])->fetchColumn();
        if ($trashCount !== 0) throw new RuntimeException('Media Gallery restore did not remove the trash record.');
        $galleryAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE entity_type='media_gallery' AND entity_id=" . (int) $galleryRow['id'] . " AND action IN ('gallery_image_uploaded','gallery_metadata_updated','gallery_status_changed','gallery_image_trashed','gallery_image_restored')")->fetchColumn();
        if ($galleryAudit !== 6) throw new RuntimeException('Media Gallery upload/edit/status/trash/restore audit events were not persisted.');
    } finally {
        if (is_file($galleryFixture)) unlink($galleryFixture);
    }

    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('admin_login','homepage_revision_created','homepage_revision_approved','homepage_revision_published','homepage_rollback_draft_created','website_seo_settings_updated')")->fetchColumn();
    if ($auditCount < 9) throw new RuntimeException('Expected login, publication and rollback audit events were not persisted.');

    echo "PASS: isolated HTTP login/session, System Health role/runtime, Backup Operations inventory/verification/restore evidence, Homepage Builder publish/preview/rollback, SEO Settings, Media Gallery upload/edit/publish/trash/restore, role/CSRF boundaries and audit events.\n";
} finally {
    if (is_resource($server)) proc_terminate($server);
    if (is_file($configPath)) unlink($configPath);
    if (is_file($logPath)) unlink($logPath);
}
