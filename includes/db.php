<?php
declare(strict_types=1);

/**
 * Shared PDO connection.
 * Credentials are loaded from config/config.php, which must never be committed.
 */
$configFile = dirname(__DIR__) . '/config/config.php';

if (!is_file($configFile)) {
    throw new RuntimeException('Database configuration is missing. Create config/config.php from config/config.example.php.');
}

$config = require $configFile;
$db = $config['database'] ?? [];

foreach (['host', 'name', 'user', 'password', 'charset'] as $key) {
    if (!isset($db[$key]) || $db[$key] === '' || ($key === 'password' && $db[$key] === 'SET_DATABASE_PASSWORD_ON_HOSTING_ONLY')) {
        throw new RuntimeException('Database configuration is incomplete. Check the private hosting config.');
    }
}

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['name'], $db['charset']);

return new PDO($dsn, $db['user'], $db['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,
]);
