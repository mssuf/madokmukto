<?php
declare(strict_types=1);

/** Shared authentication and security helpers for the administration area. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('madokmukto_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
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

function admin_current_user(): ?array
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
    return $user;
}

function admin_pdo(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = require __DIR__ . '/db.php';
    }
    return $pdo;
}

function admin_audit(PDO $pdo, int $adminId, string $action, ?string $entity = null, ?int $entityId = null): void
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
