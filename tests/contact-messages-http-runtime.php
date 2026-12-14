<?php
declare(strict_types=1);

/**
 * Contact Messages authenticated HTTP/MySQL runtime acceptance.
 * Uses synthetic message records and disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('CONTACT_MESSAGES_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('CONTACT_MESSAGES_TEST_DB_NAME') ?: 'contact_messages_http_test';
$user = getenv('CONTACT_MESSAGES_TEST_DB_USER') ?: 'root';
$password = getenv('CONTACT_MESSAGES_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Contact Messages HTTP CI',
    'base_url' => 'http://127.0.0.1:18775',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-contact-messages-' . getmypid() . '.log';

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
        CONSTRAINT fk_contact_messages_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE contact_messages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(30) NULL,
        subject VARCHAR(180) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
        ip_hash CHAR(64) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), KEY idx_contact_status_date(status,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-CONTACT-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insertAdmin = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insertAdmin->execute(['CI Contact Admin', 'contact-admin@example.invalid', $hash, 'admin', 'active']);
    $adminId = (int) $pdo->lastInsertId();
    $insertAdmin->execute(['CI Contact Editor', 'contact-editor@example.invalid', $hash, 'editor', 'active']);

    $insertMessage = $pdo->prepare('INSERT INTO contact_messages(full_name,email,phone,subject,message,status) VALUES(?,?,?,?,?,?)');
    $insertMessage->execute(['CI Contact Person', 'person@example.invalid', '01700000021', 'Runtime contact inquiry', '<script>alert("x")</script> Please reply.', 'new']);
    $messageId = (int) $pdo->lastInsertId();
    $insertMessage->execute(['CI Read Message', 'read@example.invalid', '01700000022', 'Already read', 'Synthetic read message.', 'read']);
    $readId = (int) $pdo->lastInsertId();

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18775', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Contact Messages HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18775/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Contact Messages CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Contact Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/contact-messages.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Contact Messages page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $assertSaved = static function (array $response, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: contact-messages.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18775/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Contact Messages HTTP server did not become ready.');

    $admin = $login('contact-admin@example.invalid');
    $editor = $login('contact-editor@example.invalid');
    if ($request('/admin/contact-messages.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Contact Messages route was not redirected.');
    if ($request('/admin/contact-messages.php', $editor)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed private Contact Messages.');

    list($page, $token) = $pageWithToken($admin);
    if (strpos($page['body'], 'CI Contact Person') === false
        || strpos($page['body'], '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;') === false
        || strpos($page['body'], '<script>alert("x")</script>') !== false) {
        throw new RuntimeException('Contact message data was not rendered with expected HTML escaping.');
    }
    $filtered = $request('/admin/contact-messages.php?status=new', $admin);
    if ($filtered['status'] !== 200 || strpos($filtered['body'], 'CI Contact Person') === false
        || strpos($filtered['body'], 'CI Read Message') !== false) {
        throw new RuntimeException('Contact Messages status filter returned incorrect records.');
    }

    // Status transitions are persisted with an audit record.
    list($page, $token) = $pageWithToken($admin);
    $updated = $request('/admin/contact-messages.php', $admin, [
        'csrf' => $token, 'message_id' => (string) $messageId, 'status' => 'replied',
    ]);
    $assertSaved($updated, 'Contact message status update');
    if ($pdo->query('SELECT status FROM contact_messages WHERE id=' . $messageId)->fetchColumn() !== 'replied') {
        throw new RuntimeException('Contact message status update did not persist.');
    }
    $audit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND action='contact_message_status_changed' AND entity_type='contact_message' AND entity_id=?");
    $audit->execute([$adminId, $messageId]);
    if ((int) $audit->fetchColumn() !== 1) throw new RuntimeException('Contact message status audit event was not persisted.');

    // Repeating the same status is idempotent and does not duplicate the audit event.
    list($page, $token) = $pageWithToken($admin);
    $same = $request('/admin/contact-messages.php', $admin, [
        'csrf' => $token, 'message_id' => (string) $messageId, 'status' => 'replied',
    ]);
    $assertSaved($same, 'Idempotent Contact message status update');
    $audit->execute([$adminId, $messageId]);
    if ((int) $audit->fetchColumn() !== 1) throw new RuntimeException('No-op Contact message update created a duplicate audit event.');

    // Invalid status and missing CSRF must not mutate records.
    list($page, $token) = $pageWithToken($admin);
    $invalid = $request('/admin/contact-messages.php', $admin, [
        'csrf' => $token, 'message_id' => (string) $messageId, 'status' => 'deleted',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'অনুরোধটি সঠিক নয়।') === false
        || $pdo->query('SELECT status FROM contact_messages WHERE id=' . $messageId)->fetchColumn() !== 'replied') {
        throw new RuntimeException('Invalid Contact message status was not rejected safely.');
    }
    $noCsrf = $request('/admin/contact-messages.php', $admin, [
        'message_id' => (string) $messageId, 'status' => 'archived',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') === false
        || $pdo->query('SELECT status FROM contact_messages WHERE id=' . $messageId)->fetchColumn() !== 'replied') {
        throw new RuntimeException('Contact message status update accepted a missing CSRF token.');
    }

    // Required audit failure must roll back the status change.
    $pdo->exec("CREATE TRIGGER contact_messages_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action = 'contact_message_status_changed' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced Contact Messages audit failure';
          END IF;
        END");
    $triggerCreated = true;
    list($page, $token) = $pageWithToken($admin);
    $failed = $request('/admin/contact-messages.php', $admin, [
        'csrf' => $token, 'message_id' => (string) $readId, 'status' => 'archived',
    ]);
    if ($failed['status'] !== 200 || strpos($failed['body'], 'আপডেট করা যায়নি।') === false
        || $pdo->query('SELECT status FROM contact_messages WHERE id=' . $readId)->fetchColumn() !== 'read') {
        throw new RuntimeException('Contact message status change was not rolled back after audit failure.');
    }
    $pdo->exec('DROP TRIGGER contact_messages_force_audit_failure');
    $triggerCreated = false;

    echo "PASS: Contact Messages authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: RBAC, private PII access, HTML escaping, status filter, status transitions, idempotency, CSRF, audit and rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS contact_messages_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
