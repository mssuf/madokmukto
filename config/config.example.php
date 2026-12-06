<?php
/**
 * Public template only.
 * Copy this file to config/config.php on the hosting account.
 * Never commit config/config.php or real passwords/API keys.
 */
return [
    'app_name' => 'Madokmukto Foundation',
    'base_url' => 'https://madokmuktofoundation.com',
    'timezone' => 'Asia/Dhaka',
    // Generate a random secret of at least 32 characters and set it only in config/config.php.
    'setup_key' => 'REPLACE_WITH_A_LONG_RANDOM_SETUP_KEY',
    'database' => [
        // Hostnin MySQL details. Set the password privately on the hosting account.
        'host' => 'sdb-76.hosting.stackcp.net',
        'name' => 'madokmukto-353037336988',
        'user' => 'user-7947',
        'password' => 'SET_DATABASE_PASSWORD_ON_HOSTING_ONLY',
        'charset' => 'utf8mb4',
    ],
];
