<?php
declare(strict_types=1);

/**
 * Website Settings authenticated HTTP/MySQL runtime acceptance.
 * Uses disposable CI MySQL and synthetic Admin identities only.
 */
$root = dirname(__DIR__);
$host = getenv('SITE_SETTINGS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('SITE_SETTINGS_TEST_DB_NAME') ?: 'site_settings_http_test';
$user = getenv('SITE_SETTINGS_TEST_DB_USER') ?: 'root';
$password = getenv('SITE_SETTINGS_TEST_DB_PASSWORD') ?: '';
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
    if (!mkdir($configDir, 0755, true) && !is_dir($configDir)) {
        throw new RuntimeException('Could not create isolated CI config directory.');
    }
    $createdConfigDir = true;
}
if (is_file($configPath)) {
    throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
}
$config = [
    'app_name' => 'Website Settings HTTP CI',
    'base_url' => 'http://127.0.0.1:18771',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
$configSource = "<?php\nreturn " . var_export($config, true) . ";\n";
file_put_contents($configPath, $configSource);

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-site-settings-' . getmypid() . '.log';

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
        CONSTRAINT fk_site_settings_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE site_settings (
        setting_key VARCHAR(120) NOT NULL,
        setting_value TEXT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-SETTINGS-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Website Admin', 'settings-admin@example.invalid', $hash, 'admin', 'active']);
    $insert->execute(['CI Website Editor', 'settings-editor@example.invalid', $hash, 'editor', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18771', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Website Settings HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18771/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) {
            throw new RuntimeException('Website Settings CSRF token was not rendered.');
        }
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $probePublicSettings = static function () use ($root): array {
        $code = 'require ' . var_export($root . '/includes/site_settings.php', true) . ';'
            . 'echo json_encode(madokmukto_public_site_settings(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);';
        $process = proc_open(
            [PHP_BINARY, '-r', $code],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root
        );
        if (!is_resource($process)) throw new RuntimeException('Could not execute public site-settings helper probe.');
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        if ($exit !== 0) throw new RuntimeException('Public settings helper probe failed: ' . substr((string) $errors, 0, 500));
        $decoded = json_decode((string) $output, true);
        if (!is_array($decoded)) throw new RuntimeException('Public settings helper returned invalid JSON.');
        return $decoded;
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18771/admin/index.php') !== false) {
            $ready = true;
            break;
        }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Website Settings HTTP server did not become ready.');

    $admin = $login('settings-admin@example.invalid');
    $editor = $login('settings-editor@example.invalid');
    if ($request('/admin/site-settings.php')['status'] !== 302) {
        throw new RuntimeException('Unauthenticated Website Settings route was not redirected.');
    }
    $denied = $request('/admin/site-settings.php', $editor);
    if ($denied['status'] !== 403) throw new RuntimeException('Editor role unexpectedly accessed Website Settings: HTTP ' . $denied['status']);

    $page = $request('/admin/site-settings.php', $admin);
    if ($page['status'] !== 200 || strpos($page['body'], 'ওয়েবসাইট সেটিংস') === false) {
        throw new RuntimeException('Authorized Website Settings page did not render.');
    }
    $token = $csrf($page['body']);
    $values = [
        'site_name_bn' => 'মাদকমুক্ত ফাউন্ডেশন CI',
        'site_name_en' => 'Madokmukto Foundation CI',
        'established_year' => '2015',
        'default_language' => 'bn',
        'site_tagline_bn' => 'পরীক্ষামূলক বাংলা পরিচিতি',
        'site_tagline_en' => 'Synthetic English tagline',
        'contact_email' => 'ci-contact@example.invalid',
        'contact_phone' => '+8801700000011',
        'address_bn' => 'পরীক্ষামূলক ঠিকানা, গৌরীপুর',
        'address_en' => 'Synthetic address, Gauripur',
    ];
    $saved = $request('/admin/site-settings.php', $admin, array_merge(['csrf' => $token], $values));
    if ($saved['status'] !== 200 || strpos($saved['body'], 'ওয়েবসাইট সেটিংস সফলভাবে সংরক্ষিত হয়েছে।') === false) {
        throw new RuntimeException('Website Settings valid save failed: HTTP ' . $saved['status']);
    }
    $stored = $pdo->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll();
    $storedMap = [];
    foreach ($stored as $row) $storedMap[$row['setting_key']] = $row['setting_value'];
    foreach ($values as $key => $value) {
        if (!isset($storedMap[$key]) || $storedMap[$key] !== $value) {
            throw new RuntimeException('Website setting did not persist: ' . $key);
        }
    }

    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='website_settings_updated' AND entity_type='site_settings'")->fetchColumn();
    if ($auditCount !== 1) throw new RuntimeException('Website Settings save did not persist exactly one audit event.');

    // Invalid data and CSRF failures must not mutate the persisted allowlist.
    $snapshot = $storedMap;
    $page = $request('/admin/site-settings.php', $admin);
    $invalidValues = array_merge($values, ['csrf' => $csrf($page['body']), 'contact_email' => 'not-an-email']);
    $invalid = $request('/admin/site-settings.php', $admin, $invalidValues);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'এক বা একাধিক তথ্য সঠিক নয়।') === false) {
        throw new RuntimeException('Invalid Website Settings input was not rejected.');
    }
    $afterInvalid = $pdo->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll();
    foreach ($afterInvalid as $row) {
        if (isset($snapshot[$row['setting_key']]) && $snapshot[$row['setting_key']] !== $row['setting_value']) {
            throw new RuntimeException('Invalid Website Settings input changed persisted data.');
        }
    }
    $noCsrf = $request('/admin/site-settings.php', $admin, $values);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি।') === false) {
        throw new RuntimeException('Website Settings accepted a missing CSRF token.');
    }
    $afterCsrf = $pdo->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll();
    foreach ($afterCsrf as $row) {
        if (isset($snapshot[$row['setting_key']]) && $snapshot[$row['setting_key']] !== $row['setting_value']) {
            throw new RuntimeException('CSRF-rejected Website Settings request changed persisted data.');
        }
    }

    // Public helper must expose only allowlisted keys and reflect saved values.
    $public = $probePublicSettings();
    foreach (['site_name_bn','site_name_en','established_year','default_language','site_tagline_bn','site_tagline_en','contact_email','contact_phone','address_bn','address_en'] as $key) {
        if (!array_key_exists($key, $public) || $public[$key] !== $values[$key]) {
            throw new RuntimeException('Public site settings helper did not expose saved allowlisted value: ' . $key);
        }
    }
    $pdo->exec("INSERT INTO site_settings(setting_key,setting_value) VALUES('ci_unapproved_secret','must-not-leak')");
    $public = $probePublicSettings();
    if (array_key_exists('ci_unapproved_secret', $public)) {
        throw new RuntimeException('Public site settings helper exposed an unapproved setting key.');
    }

    // When the settings table is unavailable, public helper must retain safe defaults.
    $pdo->exec('RENAME TABLE site_settings TO site_settings_ci_unavailable');
    $fallback = $probePublicSettings();
    if (($fallback['site_name_bn'] ?? '') !== 'মাদকমুক্ত ফাউন্ডেশন'
        || ($fallback['contact_email'] ?? '') !== 'info@madokmuktofoundation.com') {
        throw new RuntimeException('Public settings helper did not retain safe defaults when DB table was unavailable.');
    }
    $pdo->exec('RENAME TABLE site_settings_ci_unavailable TO site_settings');

    // Force required audit write failure; all ten setting upserts must roll back.
    $pdo->exec("CREATE TRIGGER site_settings_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action = 'website_settings_updated' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced Website Settings audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $rollbackValues = array_merge($values, [
        'site_name_bn' => 'Rollback must preserve prior settings',
        'contact_email' => 'rollback@example.invalid',
        'csrf' => $csrf($request('/admin/site-settings.php', $admin)['body']),
    ]);
    $failed = $request('/admin/site-settings.php', $admin, $rollbackValues);
    if ($failed['status'] !== 200 || strpos($failed['body'], 'সেটিংস সংরক্ষণ করা যায়নি।') === false) {
        throw new RuntimeException('Website Settings audit failure did not return the safe error state.');
    }
    $afterRollback = $pdo->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll();
    foreach ($afterRollback as $row) {
        if (isset($snapshot[$row['setting_key']]) && $snapshot[$row['setting_key']] !== $row['setting_value']) {
            throw new RuntimeException('Website Settings transaction did not roll back after audit failure: ' . $row['setting_key']);
        }
    }
    $pdo->exec('DROP TRIGGER site_settings_force_audit_failure');
    $triggerCreated = false;

    echo "PASS: Website Settings authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: RBAC, ten-field persistence, validation, CSRF, public allowlist, safe fallback, audit and transaction rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS site_settings_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
