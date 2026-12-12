<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_verify_csrf()) {
    http_response_code(405);
    exit('অনুরোধটি গ্রহণ করা যায়নি।');
}
$user = admin_current_user();
if ($user) {
    try { admin_audit_required(admin_pdo(), (int) $user['id'], 'admin_logout', 'admin_user', (int) $user['id']); }
    catch (Throwable $error) { error_log('Madokmukto logout audit error: ' . $error->getMessage()); }
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
}
session_destroy();
header('Location: index.php');
exit;
