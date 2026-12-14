<?php
declare(strict_types=1);

/**
 * Admin User Management authenticated HTTP/MySQL runtime acceptance.
 * Synthetic accounts and a disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('ADMIN_USERS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('ADMIN_USERS_TEST_DB_NAME') ?: 'admin_users_http_test';
$user = getenv('ADMIN_USERS_TEST_DB_USER') ?: 'root';
$password = getenv('ADMIN_USERS_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Admin User Management HTTP CI',
    'base_url' => 'http://127.0.0.1:18774',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-admin-users-' . getmypid() . '.log';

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
        CONSTRAINT fk_admin_users_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-ADMIN-USERS-' . bin2hex(random_bytes(16));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Super Administrator', 'users-super@example.invalid', $hash, 'super_admin', 'active']);
    $superId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Content Editor', 'users-editor@example.invalid', $hash, 'editor', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18774', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Admin Users HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18774/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Admin Users CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email, string $passwordValue) use ($request, $csrf): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $passwordValue,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/users.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Admin Users page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $assertSaved = static function (array $response, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: users.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18774/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Admin Users HTTP server did not become ready.');

    $super = $login('users-super@example.invalid', $syntheticPassword);
    $editor = $login('users-editor@example.invalid', $syntheticPassword);
    if ($request('/admin/users.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Admin Users route was not redirected.');
    if ($request('/admin/users.php', $editor)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed Admin User Management.');

    // Create an account; verify password is hashed and create audit is atomic.
    list($page, $token) = $pageWithToken($super);
    $created = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'create', 'name' => 'CI Managed Account',
        'email' => 'managed-account@example.invalid', 'password' => 'CI-Managed-Password-2026',
        'role' => 'editor',
    ]);
    $assertSaved($created, 'Admin user create');
    $target = $pdo->query("SELECT id,name,email,password_hash,role,status FROM admin_users WHERE email='managed-account@example.invalid'")->fetch();
    if (!$target || $target['name'] !== 'CI Managed Account' || $target['role'] !== 'editor'
        || $target['status'] !== 'active' || !password_verify('CI-Managed-Password-2026', $target['password_hash'])
        || $target['password_hash'] === 'CI-Managed-Password-2026') {
        throw new RuntimeException('Admin user create did not persist a correctly hashed active Editor account.');
    }
    $targetId = (int) $target['id'];
    $createAudit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND action='admin_user_created' AND entity_type='admin_user' AND entity_id=?");
    $createAudit->execute([$superId, $targetId]);
    if ((int) $createAudit->fetchColumn() !== 1) throw new RuntimeException('Admin user create audit event was not persisted.');

    // Invalid account input, unsupported initial Super Admin role and missing CSRF must not insert.
    $before = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    list($page, $token) = $pageWithToken($super);
    $invalid = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'create', 'name' => 'Bad User',
        'email' => 'not-an-email', 'password' => 'short', 'role' => 'reviewer',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'নাম, ইমেইল, দায়িত্ব') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() !== $before) {
        throw new RuntimeException('Invalid Admin account input was not rejected without insertion.');
    }
    list($page, $token) = $pageWithToken($super);
    $unsupportedRole = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'create', 'name' => 'Escalation Attempt',
        'email' => 'escalation-attempt@example.invalid', 'password' => 'CI-Escalation-Password',
        'role' => 'super_admin',
    ]);
    if ($unsupportedRole['status'] !== 200 || strpos($unsupportedRole['body'], 'নাম, ইমেইল, দায়িত্ব') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() !== $before) {
        throw new RuntimeException('Create action allowed an unsupported initial Super Admin role.');
    }
    $noCsrf = $request('/admin/users.php', $super, [
        'action' => 'create', 'name' => 'CSRF Must Fail',
        'email' => 'users-csrf@example.invalid', 'password' => 'CI-CSRF-Password-2026', 'role' => 'reviewer',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() !== $before) {
        throw new RuntimeException('Admin user create accepted a missing CSRF token or changed data.');
    }

    // Duplicate email must not create a second identity.
    list($page, $token) = $pageWithToken($super);
    $duplicate = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'create', 'name' => 'Duplicate Email',
        'email' => 'managed-account@example.invalid', 'password' => 'CI-Duplicate-Password-2026',
        'role' => 'reviewer',
    ]);
    if ($duplicate['status'] !== 200
        || (int) $pdo->query("SELECT COUNT(*) FROM admin_users WHERE email='managed-account@example.invalid'")->fetchColumn() !== 1) {
        throw new RuntimeException('Duplicate Admin email created an additional account.');
    }

    // Update a target role and verify the new role is enforced on the next request.
    $targetCookies = $login('managed-account@example.invalid', 'CI-Managed-Password-2026');
    if ($request('/admin/organization.php', $targetCookies)['status'] !== 200) {
        throw new RuntimeException('New Editor account did not receive its intended content permission.');
    }
    list($page, $token) = $pageWithToken($super);
    $updated = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'update', 'id' => (string) $targetId,
        'role' => 'accounts', 'status' => 'active',
    ]);
    $assertSaved($updated, 'Admin user role update');
    $targetRole = $pdo->query('SELECT role,status FROM admin_users WHERE id=' . $targetId)->fetch();
    if (!$targetRole || $targetRole['role'] !== 'accounts' || $targetRole['status'] !== 'active') {
        throw new RuntimeException('Admin user role update did not persist.');
    }
    if ($request('/admin/organization.php', $targetCookies)['status'] !== 403) {
        throw new RuntimeException('Updated Accounts role retained Editor-only Members access.');
    }

    // Self-update must be rejected even when a forged request targets the actor.
    list($page, $token) = $pageWithToken($super);
    $selfUpdate = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'update', 'id' => (string) $superId,
        'role' => 'editor', 'status' => 'disabled',
    ]);
    if ($selfUpdate['status'] !== 200 || strpos($selfUpdate['body'], 'নিজের অ্যাকাউন্টের দায়িত্ব') === false) {
        throw new RuntimeException('Super Admin self-update was not rejected.');
    }
    $actor = $pdo->query('SELECT role,status FROM admin_users WHERE id=' . $superId)->fetch();
    if (!$actor || $actor['role'] !== 'super_admin' || $actor['status'] !== 'active') {
        throw new RuntimeException('Rejected self-update changed the active Super Admin.');
    }

    // A disabled target's existing authenticated session must be revoked on the next protected request.
    list($page, $token) = $pageWithToken($super);
    $disabled = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'update', 'id' => (string) $targetId,
        'role' => 'accounts', 'status' => 'disabled',
    ]);
    $assertSaved($disabled, 'Admin user disable');
    if ($pdo->query('SELECT status FROM admin_users WHERE id=' . $targetId)->fetchColumn() !== 'disabled') {
        throw new RuntimeException('Admin account disable did not persist.');
    }
    $revoked = $request('/admin/organization.php', $targetCookies);
    if ($revoked['status'] !== 302 || strpos(implode("\n", $revoked['headers']), 'Location: index.php') === false) {
        throw new RuntimeException('Disabled Admin account retained its authenticated session.');
    }

    // Required audit failure must roll back both account creation and account updates.
    $pdo->exec("CREATE TRIGGER admin_users_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('admin_user_created','admin_user_updated') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced Admin user audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $beforeRollback = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    list($page, $token) = $pageWithToken($super);
    $failedCreate = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'create', 'name' => 'Rollback Admin',
        'email' => 'rollback-admin@example.invalid', 'password' => 'CI-Rollback-Password-2026',
        'role' => 'reviewer',
    ]);
    if ($failedCreate['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() !== $beforeRollback
        || (int) $pdo->query("SELECT COUNT(*) FROM admin_users WHERE email='rollback-admin@example.invalid'")->fetchColumn() !== 0) {
        throw new RuntimeException('Admin user create was not rolled back after required audit failure.');
    }
    $beforeTarget = $pdo->query('SELECT role,status FROM admin_users WHERE id=' . $targetId)->fetch();
    list($page, $token) = $pageWithToken($super);
    $failedUpdate = $request('/admin/users.php', $super, [
        'csrf' => $token, 'action' => 'update', 'id' => (string) $targetId,
        'role' => 'reviewer', 'status' => 'active',
    ]);
    $afterTarget = $pdo->query('SELECT role,status FROM admin_users WHERE id=' . $targetId)->fetch();
    if ($failedUpdate['status'] !== 200 || !$afterTarget
        || $afterTarget['role'] !== $beforeTarget['role'] || $afterTarget['status'] !== $beforeTarget['status']) {
        throw new RuntimeException('Admin user update was not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER admin_users_force_audit_failure');
    $triggerCreated = false;

    echo "PASS: Admin User Management authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: Super Admin route gate, create/hash, validation, duplicate prevention, role update, self-update denial, session revocation, CSRF, audit and rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS admin_users_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
