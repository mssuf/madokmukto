<?php
declare(strict_types=1);

/**
 * Audit Logs + Hash Chain Integrity authenticated HTTP/MySQL runtime acceptance.
 * Uses synthetic audit events and disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('AUDIT_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('AUDIT_TEST_DB_NAME') ?: 'audit_http_test';
$user = getenv('AUDIT_TEST_DB_USER') ?: 'root';
$password = getenv('AUDIT_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Audit HTTP CI',
    'base_url' => 'http://127.0.0.1:18782',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-audit-' . getmypid() . '.log';

try {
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
        CONSTRAINT fk_audit_test_admin FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migration = file_get_contents($root . '/database/migrations/019_audit_log_hash_chain.sql');
    if (!is_string($migration) || trim($migration) === '') throw new RuntimeException('Migration 019 is missing or empty.');
    $statements = array_filter(array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', $migration))));
    foreach ($statements as $statement) $pdo->exec($statement);
    foreach ($statements as $statement) $pdo->exec($statement);

    $syntheticPassword = 'CI-AUDIT-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Audit Admin', 'audit-admin@example.invalid', $hash, 'admin', 'active']);
    $adminId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Audit Editor', 'audit-editor@example.invalid', $hash, 'editor', 'active']);

    // Legacy row is intentionally inserted before the first chained write to test safe backfill.
    $legacy = $pdo->prepare("INSERT INTO audit_logs(admin_user_id,action,entity_type,entity_id,ip_address) VALUES(?,?,?,?,?)");
    $legacy->execute([$adminId, 'legacy_ci_audit', 'ci_legacy', 1, '127.0.0.1']);

    // Load the real audit writer and use it to append a chain of synthetic events.
    require_once $root . '/includes/admin_auth.php';
    $auditPdo = admin_pdo();
    admin_audit_required($auditPdo, $adminId, 'ci_chain_seed', 'ci_audit', 1);
    for ($i = 0; $i < 55; $i++) {
        admin_audit_required($auditPdo, $adminId, sprintf('ci_audit_event_%03d', $i), 'ci_audit', $i + 1);
    }
    $chainCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_log_chain')->fetchColumn();
    $logCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    if ($chainCount !== $logCount) throw new RuntimeException('Audit writer did not backfill and chain every synthetic audit row.');

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18782', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Audit HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null): array {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $options = [
            'method' => $post === null ? 'GET' : 'POST',
            'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 12,
            'header' => implode("\r\n", $headers),
        ];
        if ($post !== null) {
            $options['content'] = http_build_query($post);
            $options['header'] .= ($options['header'] !== '' ? "\r\n" : '') . 'Content-Type: application/x-www-form-urlencoded';
        }
        $body = @file_get_contents('http://127.0.0.1:18782/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Audit Admin CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Audit Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18782/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Audit HTTP server did not become ready.');

    $admin = $login('audit-admin@example.invalid');
    $editor = $login('audit-editor@example.invalid');
    if ($request('/admin/audit-logs.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Audit Logs route was not redirected.');
    if ($request('/admin/audit-integrity.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Audit Integrity route was not redirected.');
    foreach (['audit-logs.php','audit-integrity.php'] as $route) {
        if ($request('/admin/' . $route, $editor)['status'] !== 403) {
            throw new RuntimeException('Editor unexpectedly accessed ' . $route . '.');
        }
    }

    $beforeRead = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    $logsPage = $request('/admin/audit-logs.php', $admin);
    if ($logsPage['status'] !== 200 || strpos($logsPage['body'], 'CI Audit Admin') === false
        || strpos($logsPage['body'], 'ci_audit_event_054') === false
        || strpos($logsPage['body'], 'পৃষ্ঠা ১ / 2') === false) {
        throw new RuntimeException('Audit Logs first page did not render the latest events and pagination.');
    }
    $pageTwo = $request('/admin/audit-logs.php?page=2', $admin);
    if ($pageTwo['status'] !== 200 || strpos($pageTwo['body'], 'ci_audit_event_004') === false) {
        throw new RuntimeException('Audit Logs second page did not render older records.');
    }
    $headers = implode("\n", $logsPage['headers']);
    if (stripos($headers, 'Cache-Control: private, no-store') === false
        || stripos($headers, 'X-Content-Type-Options: nosniff') === false) {
        throw new RuntimeException('Audit Logs response is missing private cache or nosniff headers.');
    }

    $integrity = $request('/admin/audit-integrity.php', $admin);
    if ($integrity['status'] !== 200 || strpos($integrity['body'], 'Hash chain যাচাই সফল') === false
        || strpos($integrity['body'], 'পরীক্ষিত রেকর্ড:') === false) {
        throw new RuntimeException('Audit Integrity page did not verify the intact chain.');
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() !== $beforeRead + 2) {
        throw new RuntimeException('Read-only Audit pages unexpectedly wrote audit rows beyond the two login events.');
    }

    // Alter an old persisted payload without changing its chain metadata; verification must detect it.
    $tamperId = (int) $pdo->query("SELECT id FROM audit_logs WHERE action='legacy_ci_audit' LIMIT 1")->fetchColumn();
    $pdo->exec("UPDATE audit_logs SET action='tampered_ci_audit' WHERE id=" . $tamperId);
    $tampered = $request('/admin/audit-integrity.php', $admin);
    if ($tampered['status'] !== 200 || strpos($tampered['body'], 'Hash chain-এ অমিল') === false
        || strpos($tampered['body'], 'Hash mismatch at audit record ID ' . $tamperId) === false) {
        throw new RuntimeException('Audit Integrity page failed to detect a tampered historical audit payload.');
    }

    echo "PASS: Audit Logs and Hash Chain Integrity authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: Migration 019 replay, legacy backfill, paginated read-only logs, role denial, intact verification and tamper detection\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
