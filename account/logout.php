<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/personal_auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !personal_verify_csrf()) {
    http_response_code(405);
    exit('অনুরোধ গ্রহণযোগ্য নয়।');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time()-42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: /account/login.php');
exit;
