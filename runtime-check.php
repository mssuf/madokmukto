<?php
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo "PHP_VERSION=" . PHP_VERSION . "\n";
echo "PHP_VERSION_ID=" . PHP_VERSION_ID . "\n";
echo "PDO_MYSQL=" . (extension_loaded('pdo_mysql') ? 'yes' : 'no') . "\n";
echo "SESSION_EXTENSION=" . (extension_loaded('session') ? 'yes' : 'no') . "\n";
try {
    require_once __DIR__ . '/includes/admin_auth.php';
    echo "AUTH_INCLUDE=ok\n";
    echo "CURRENT_USER=" . (admin_current_user() ? 'yes' : 'no') . "\n";
    echo "CSRF_TOKEN=" . (admin_csrf_token() !== '' ? 'ok' : 'failed') . "\n";
} catch (Throwable $e) {
    echo "AUTH_EXCEPTION=" . get_class($e) . "\n";
    echo "AUTH_MESSAGE=" . $e->getMessage() . "\n";
}
