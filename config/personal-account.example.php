<?php
declare(strict_types=1);

/**
 * Private Personal Account configuration template.
 * Copy to config/personal-account.php on the account hosting only.
 * Never place production credentials in Git.
 */
return [
    'app_name' => 'Madokmukto Personal Account',
    'base_url' => 'https://account.madokmuktofoundation.com',
    'timezone' => 'Asia/Dhaka',
    'database' => [
        'host' => 'SET_HOSTING_DATABASE_HOST',
        'name' => 'hcp558074_personalaccount',
        'user' => 'hcp558074_account',
        'password' => 'SET_PRIVATE_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'from_address' => 'no-reply@account.madokmuktofoundation.com',
        'from_name' => 'Madokmukto Personal Account',
    ],
];
