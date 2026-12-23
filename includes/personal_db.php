<?php
declare(strict_types=1);

/** Dedicated Personal Account PDO. No Foundation config or DB fallback. */
$configFile = dirname(__DIR__) . '/config/personal-account.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Personal Account configuration is missing. Create config/personal-account.php from config/personal-account.example.php.');
}
$config = require $configFile;
$db = is_array($config) ? ($config['database'] ?? []) : [];
foreach (['host', 'name', 'user', 'password', 'charset'] as $key) {
    if (!isset($db[$key]) || !is_string($db[$key]) || trim($db[$key]) === '' ||
        ($key === 'password' && $db[$key] === 'SET_PRIVATE_DATABASE_PASSWORD') ||
        ($key === 'host' && $db[$key] === 'SET_HOSTING_DATABASE_HOST')) {
        throw new RuntimeException('Personal Account database configuration is incomplete.');
    }
}
if (!preg_match('/^[a-zA-Z0-9_]+$/', $db['charset']) || $db['charset'] !== 'utf8mb4') {
    throw new RuntimeException('Personal Account database charset must be utf8mb4.');
}
$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $db['host'], $db['name']);
return new PDO($dsn, $db['user'], $db['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,
]);
