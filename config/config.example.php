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
    // Keep disabled in Production. Enable only after verifying a real archive,
    // its SHA-256 checksum, and a successful isolated restore test.
    'allow_high_risk_locality_migrations' => false,
    'database' => [
        // Hostnin MySQL details. Set the password privately on the hosting account.
        'host' => 'sdb-76.hosting.stackcp.net',
        'name' => 'madokmukto-353037336988',
        'user' => 'user-7947',
        'password' => 'SET_DATABASE_PASSWORD_ON_HOSTING_ONLY',
        'charset' => 'utf8mb4',
    ],
];
