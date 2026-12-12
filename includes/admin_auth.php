<?php
declare(strict_types=1);

/** Shared authentication and security helpers for the administration area. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('madokmukto_admin');
    $secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    // The options-array signature requires PHP 7.3+. Keep the login page
    // compatible with older shared-hosting PHP runtimes as well.
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/', '', $secureCookie, true);
    }
    session_start();
}

function admin_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): bool
{
    $posted = (string) ($_POST['csrf'] ?? '');
    return $posted !== '' && isset($_SESSION['admin_csrf'])
        && hash_equals((string) $_SESSION['admin_csrf'], $posted);
}

function admin_current_user()
{
    return isset($_SESSION['admin_user']) && is_array($_SESSION['admin_user'])
        ? $_SESSION['admin_user'] : null;
}

function admin_require_login(): array
{
    $user = admin_current_user();
    if (!$user) {
        header('Location: index.php');
        exit;
    }

    // Re-check account status and role on every protected request so a disabled
    // account or changed permission takes effect immediately, not after logout.
    try {
        $stmt = admin_pdo()->prepare(
            'SELECT id, name, email, role, status, password_hash FROM admin_users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => (int) ($user['id'] ?? 0)]);
        $account = $stmt->fetch();
    } catch (Throwable $error) {
        error_log('Madokmukto session validation failed: ' . $error->getMessage());
        http_response_code(503);
        exit('প্রশাসনিক সেবা সাময়িকভাবে পাওয়া যাচ্ছে না।');
    }

    if (!$account || $account['status'] !== 'active'
        || empty($user['password_fingerprint'])
        || !hash_equals((string) $user['password_fingerprint'], hash('sha256', (string) $account['password_hash']))) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: index.php');
        exit;
    }

    $freshUser = [
        'id' => (int) $account['id'],
        'name' => (string) $account['name'],
        'email' => (string) $account['email'],
        'role' => (string) $account['role'],
        'password_fingerprint' => hash('sha256', (string) $account['password_hash']),
    ];
    $_SESSION['admin_user'] = $freshUser;
    return $freshUser;
}

function admin_pdo(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = require __DIR__ . '/db.php';
    }
    return $pdo;
}

function admin_audit_required(PDO $pdo, int $adminId, string $action, $entity = null, $entityId = null)
{
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (admin_user_id, action, entity_type, entity_id, ip_address)
         VALUES (:admin_id, :action, :entity, :entity_id, :ip)'
    );
    $stmt->execute([
        'admin_id' => $adminId,
        'action' => $action,
        'entity' => $entity,
        'entity_id' => $entityId,
        'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
    ]);
}

function admin_audit(PDO $pdo, int $adminId, string $action, $entity = null, $entityId = null)
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (admin_user_id, action, entity_type, entity_id, ip_address)
             VALUES (:admin_id, :action, :entity, :entity_id, :ip)'
        );
        $stmt->execute([
            'admin_id' => $adminId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    } catch (Throwable $error) {
        error_log('Madokmukto audit log failed: ' . $error->getMessage());
    }
}


/** Stable, privacy-preserving rate-limit buckets for source IP and account. */
function admin_login_buckets(string $email): array
{
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
    return [
        hash('sha256', 'ip|' . $ip),
        hash('sha256', 'account|' . strtolower(trim($email))),
    ];
}

function admin_login_is_limited(PDO $pdo, array $buckets): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM admin_login_limits
         WHERE bucket_hash = :bucket AND locked_until IS NOT NULL AND locked_until > NOW()
         LIMIT 1'
    );
    foreach ($buckets as $bucket) {
        $stmt->execute(['bucket' => $bucket]);
        if ($stmt->fetchColumn()) {
            return true;
        }
    }
    return false;
}

function admin_login_record_failure(PDO $pdo, array $buckets)
{
    $stmt = $pdo->prepare(
        'INSERT INTO admin_login_limits (bucket_hash, failed_attempts, window_started_at, locked_until)
         VALUES (:bucket, 1, NOW(), NULL)
         ON DUPLICATE KEY UPDATE
           locked_until = IF(window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE), NULL,
                             IF(failed_attempts >= 4, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until)),
           failed_attempts = IF(window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE), 1,
                                 LEAST(failed_attempts + 1, 255)),
           window_started_at = IF(window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE), NOW(), window_started_at)'
    );
    foreach ($buckets as $bucket) {
        $stmt->execute(['bucket' => $bucket]);
    }
}

function admin_login_clear_limits(PDO $pdo, array $buckets)
{
    $stmt = $pdo->prepare('DELETE FROM admin_login_limits WHERE bucket_hash = :bucket');
    foreach ($buckets as $bucket) {
        $stmt->execute(['bucket' => $bucket]);
    }
}
