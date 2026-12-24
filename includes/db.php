<?php
declare(strict_types=1);

/**
 * Shared PDO connection.
 * Production credentials are loaded from the private config/config.php file.
 * An isolated Render preview may instead use MADOKMUKTO_PREVIEW_DB_* variables.
 */
$configFile = dirname(__DIR__) . '/config/config.php';

if (is_file($configFile) && getenv('MADOKMUKTO_PREVIEW_MODE') !== '1') {
    $config = require $configFile;
    $db = $config['database'] ?? [];
} else {
    // Explicit preview mode never loads a local Production config file.
    $previewKeys = [
        'host' => 'MADOKMUKTO_PREVIEW_DB_HOST',
        'name' => 'MADOKMUKTO_PREVIEW_DB_NAME',
        'user' => 'MADOKMUKTO_PREVIEW_DB_USER',
        'password' => 'MADOKMUKTO_PREVIEW_DB_PASSWORD',
        'charset' => 'MADOKMUKTO_PREVIEW_DB_CHARSET',
        'port' => 'MADOKMUKTO_PREVIEW_DB_PORT',
    ];
    $db = [];
    foreach ($previewKeys as $key => $environmentName) {
        $value = getenv($environmentName);
        if ($value !== false) {
            $db[$key] = $value;
        }
    }
}

foreach (['host', 'name', 'user', 'password', 'charset'] as $key) {
    if (!isset($db[$key]) || $db[$key] === '' || ($key === 'password' && $db[$key] === 'SET_DATABASE_PASSWORD_ON_HOSTING_ONLY')) {
        throw new RuntimeException('Database configuration is missing or incomplete. Configure the private hosting config or all isolated Preview database environment variables.');
    }
}

$port = $db['port'] ?? null;
if ($port !== null && $port !== '') {
    $port = filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($port === false) {
        throw new RuntimeException('Database port must be a valid TCP port number.');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $port, $db['name'], $db['charset']);
} else {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['name'], $db['charset']);
}

$pdo = new PDO($dsn, $db['user'], $db['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,
]);

// Provision only the two missing public-site tables in the isolated Preview DB.
if (getenv('MADOKMUKTO_PREVIEW_MODE') === '1') {
    require __DIR__ . '/preview_schema_bootstrap.php';
}

return $pdo;
