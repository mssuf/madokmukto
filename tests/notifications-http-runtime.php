<?php
declare(strict_types=1);

/**
 * Admin Notifications authenticated HTTP/MySQL runtime acceptance.
 * Synthetic identities and disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('NOTIFICATIONS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('NOTIFICATIONS_TEST_DB_NAME') ?: 'notifications_http_test';
$user = getenv('NOTIFICATIONS_TEST_DB_USER') ?: 'root';
$password = getenv('NOTIFICATIONS_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Notifications HTTP CI',
    'base_url' => 'http://127.0.0.1:18772',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-notifications-' . getmypid() . '.log';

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
        CONSTRAINT fk_notifications_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migration = file_get_contents($root . '/database/migrations/023_admin_notifications.sql');
    if (!is_string($migration) || trim($migration) === '') {
        throw new RuntimeException('Notification migration 023 is missing or empty.');
    }
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) $pdo->exec($statement);
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) $pdo->exec($statement);
    $tableCount = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='admin_notifications'")->fetchColumn();
    if ($tableCount !== 1) throw new RuntimeException('Migration 023 replay did not leave the notification table ready.');

    $syntheticPassword = 'CI-NOTIFY-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Notifications Admin', 'notify-admin@example.invalid', $hash, 'admin', 'active']);
    $adminId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Notifications Editor', 'notify-editor@example.invalid', $hash, 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Notifications Accounts', 'notify-accounts@example.invalid', $hash, 'accounts', 'active']);
    $accountsId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Notifications Disabled', 'notify-disabled@example.invalid', $hash, 'reviewer', 'disabled']);
    $disabledId = (int) $pdo->lastInsertId();

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18772', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Notifications HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18772/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
            throw new RuntimeException('Notifications CSRF token was not rendered.');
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
    $assertSavedRedirect = static function (array $response, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: notifications.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/notifications.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Notifications page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18772/admin/index.php') !== false) {
            $ready = true;
            break;
        }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Notifications HTTP server did not become ready.');

    $admin = $login('notify-admin@example.invalid');
    $editor = $login('notify-editor@example.invalid');
    $accounts = $login('notify-accounts@example.invalid');
    if ($request('/admin/notifications.php')['status'] !== 302) {
        throw new RuntimeException('Unauthenticated Notifications route was not redirected.');
    }
    foreach ([['cookies' => $editor, 'name' => 'Editor'], ['cookies' => $accounts, 'name' => 'Accounts']] as $role) {
        $page = $request('/admin/notifications.php', $role['cookies']);
        if ($page['status'] !== 200 || strpos($page['body'], 'নোটিফিকেশন কেন্দ্র') === false
            || strpos($page['body'], 'নতুন নোটিফিকেশন পাঠান') !== false) {
            throw new RuntimeException($role['name'] . ' could not access own inbox safely or saw the send form.');
        }
    }

    // Admin sends a private message to one recipient; only that recipient sees it.
    list($page, $token) = $pageWithToken($admin);
    $sent = $request('/admin/notifications.php', $admin, [
        'csrf' => $token, 'action' => 'send', 'title' => 'Private CI notice',
        'body' => 'Only the selected synthetic recipient should see this message.',
        'priority' => 'warning', 'recipient_admin_id' => (string) $editorId,
    ]);
    $assertSavedRedirect($sent, 'Private notification send');
    $privateId = (int) $pdo->query("SELECT id FROM admin_notifications WHERE title='Private CI notice'")->fetchColumn();
    if ($privateId < 1 || (int) $pdo->query('SELECT recipient_admin_id FROM admin_notifications WHERE id=' . $privateId)->fetchColumn() !== $editorId) {
        throw new RuntimeException('Private notification did not persist to the selected recipient.');
    }
    $editorPage = $request('/admin/notifications.php', $editor);
    if ($editorPage['status'] !== 200 || strpos($editorPage['body'], 'Private CI notice') === false) {
        throw new RuntimeException('Selected recipient could not see their private notification.');
    }
    $adminPage = $request('/admin/notifications.php', $admin);
    if (strpos($adminPage['body'], 'Private CI notice') !== false) {
        throw new RuntimeException('Sender or another Admin inbox exposed the recipient-private notification.');
    }

    // Recipient ownership must be enforced even for a forged mark_read ID.
    list($page, $token) = $pageWithToken($admin);
    $insertOwn = $pdo->prepare('INSERT INTO admin_notifications(recipient_admin_id,title,body,priority) VALUES(?,?,?,?)');
    $insertOwn->execute([$adminId, 'Admin-only CI notice', 'Admin private body', 'info']);
    $adminOnlyId = (int) $pdo->lastInsertId();
    $forged = $request('/admin/notifications.php', $editor, [
        'csrf' => $csrf($editorPage['body']), 'action' => 'mark_read', 'id' => (string) $adminOnlyId,
    ]);
    $assertSavedRedirect($forged, 'Cross-recipient mark_read request');
    if ($pdo->query('SELECT read_at FROM admin_notifications WHERE id=' . $adminOnlyId)->fetchColumn() !== null) {
        throw new RuntimeException('Editor marked another Admin recipient notification as read.');
    }

    // Mark one and then all: only the current recipient's unread rows may change.
    list($editorPage, $editorToken) = $pageWithToken($editor);
    $marked = $request('/admin/notifications.php', $editor, [
        'csrf' => $editorToken, 'action' => 'mark_read', 'id' => (string) $privateId,
    ]);
    $assertSavedRedirect($marked, 'Mark own notification read');
    if ($pdo->query('SELECT read_at FROM admin_notifications WHERE id=' . $privateId)->fetchColumn() === null) {
        throw new RuntimeException('Recipient could not mark their own notification as read.');
    }
    $insertOwn->execute([$editorId, 'Editor unread', 'Unread test', 'info']);
    $editorUnreadId = (int) $pdo->lastInsertId();
    list($adminPage, $adminToken) = $pageWithToken($admin);
    $adminMarkAll = $request('/admin/notifications.php', $admin, [
        'csrf' => $adminToken, 'action' => 'mark_all_read',
    ]);
    $assertSavedRedirect($adminMarkAll, 'Mark all own notifications read');
    if ($pdo->query('SELECT read_at FROM admin_notifications WHERE id=' . $adminOnlyId)->fetchColumn() === null) {
        throw new RuntimeException('Admin mark_all_read did not mark the current Admin inbox.');
    }
    if ($pdo->query('SELECT read_at FROM admin_notifications WHERE id=' . $editorUnreadId)->fetchColumn() !== null) {
        throw new RuntimeException('Admin mark_all_read changed another recipient inbox.');
    }

    // Validation, missing CSRF and non-manager send denial must not insert records.
    $before = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn();
    list($page, $token) = $pageWithToken($admin);
    $invalid = $request('/admin/notifications.php', $admin, [
        'csrf' => $token, 'action' => 'send', 'title' => '', 'body' => 'Invalid', 'priority' => 'urgent',
        'recipient_admin_id' => (string) $editorId,
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'শিরোনাম, বিবরণ অথবা গুরুত্বের মান সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn() !== $before) {
        throw new RuntimeException('Invalid notification data was not rejected without insertion.');
    }
    $noCsrf = $request('/admin/notifications.php', $admin, [
        'action' => 'send', 'title' => 'CSRF failure', 'body' => 'Must not persist',
        'priority' => 'info', 'recipient_admin_id' => (string) $editorId,
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই করা যায়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn() !== $before) {
        throw new RuntimeException('Notification send accepted a missing CSRF token or changed data.');
    }
    list($editorPage, $editorToken) = $pageWithToken($editor);
    $editorSend = $request('/admin/notifications.php', $editor, [
        'csrf' => $editorToken, 'action' => 'send', 'title' => 'Unauthorized send',
        'body' => 'Editor must not send', 'priority' => 'info', 'recipient_admin_id' => (string) $adminId,
    ]);
    if ($editorSend['status'] !== 200 || strpos($editorSend['body'], 'এই কাজের জন্য আপনার অনুমতি নেই।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn() !== $before) {
        throw new RuntimeException('Non-manager Editor sent a notification or inserted records.');
    }

    // Broadcast reaches active accounts only; disabled account is excluded.
    list($page, $token) = $pageWithToken($admin);
    $broadcast = $request('/admin/notifications.php', $admin, [
        'csrf' => $token, 'action' => 'send', 'title' => 'CI broadcast',
        'body' => 'Broadcast to active synthetic Admin accounts.',
        'priority' => 'urgent', 'recipient_admin_id' => '0',
    ]);
    $assertSavedRedirect($broadcast, 'Broadcast notification send');
    $broadcastRows = $pdo->query("SELECT recipient_admin_id FROM admin_notifications WHERE title='CI broadcast' ORDER BY recipient_admin_id")->fetchAll(PDO::FETCH_COLUMN);
    $broadcastRecipients = array_map('intval', $broadcastRows);
    sort($broadcastRecipients);
    $expectedRecipients = [$adminId, $editorId, $accountsId];
    sort($expectedRecipients);
    if ($broadcastRecipients !== $expectedRecipients || in_array($disabledId, $broadcastRecipients, true)) {
        throw new RuntimeException('Broadcast did not target exactly the active Admin accounts.');
    }

    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='admin_notification_sent' AND entity_type='admin_notification'")->fetchColumn();
    if ($auditCount !== 2) throw new RuntimeException('Private and broadcast sends did not each persist one required audit event.');

    // A required audit failure must roll back all recipients of a broadcast.
    $pdo->exec("CREATE TRIGGER notifications_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action = 'admin_notification_sent' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced notification audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $beforeRollback = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn();
    list($page, $token) = $pageWithToken($admin);
    $failed = $request('/admin/notifications.php', $admin, [
        'csrf' => $token, 'action' => 'send', 'title' => 'Rollback broadcast',
        'body' => 'Must roll back all rows', 'priority' => 'warning', 'recipient_admin_id' => '0',
    ]);
    if ($failed['status'] !== 200 || strpos($failed['body'], 'নোটিফিকেশন আপডেট করা যায়নি।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn() !== $beforeRollback
        || (int) $pdo->query("SELECT COUNT(*) FROM admin_notifications WHERE title='Rollback broadcast'")->fetchColumn() !== 0) {
        throw new RuntimeException('Broadcast rows were not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER notifications_force_audit_failure');
    $triggerCreated = false;

    echo "PASS: Admin Notifications authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: private inbox isolation, mark-read ownership, manager-only send, broadcast targeting, validation, CSRF, audit and transaction rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS notifications_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
