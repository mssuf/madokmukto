<?php
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo "PHP_VERSION=" . PHP_VERSION . "\n";
echo "PHP_VERSION_ID=" . PHP_VERSION_ID . "\n";
echo "PDO=" . (extension_loaded('pdo') ? 'yes' : 'no') . "\n";
echo "PDO_MYSQL=" . (extension_loaded('pdo_mysql') ? 'yes' : 'no') . "\n";
echo "SESSION_EXTENSION=" . (extension_loaded('session') ? 'yes' : 'no') . "\n";
if (function_exists('session_status')) {
    echo "SESSION_STATUS_BEFORE=" . session_status() . "\n";
    try {
        session_name('madokmukto_probe');
        session_set_cookie_params(0, '/', '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
        echo "SESSION_START=" . (session_start() ? 'ok' : 'failed') . "\n";
    } catch (Exception $e) {
        echo "SESSION_ERROR=" . get_class($e) . "\n";
    } catch (Throwable $e) {
        echo "SESSION_ERROR=" . get_class($e) . "\n";
    }
}
