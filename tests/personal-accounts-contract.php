<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$auth = file_get_contents($root . '/includes/personal_auth.php');
$migration = file_get_contents($root . '/database/migrations/035_personal_accounts.sql');
$register = file_get_contents($root . '/account/register.php');
$login = file_get_contents($root . '/account/login.php');
$verify = file_get_contents($root . '/account/verify.php');
$dashboard = file_get_contents($root . '/account/index.php');
$logout = file_get_contents($root . '/account/logout.php');\n$forgot = file_get_contents($root . '/account/forgot-password.php');\n$reset = file_get_contents($root . '/account/reset-password.php');\n$security = file_get_contents($root . '/account/security.php');\n$notifications = file_get_contents($root . '/account/notifications.php');\n$servicesMigration = file_get_contents($root . '/database/migrations/036_personal_account_services.sql');

foreach (['auth','migration','register','login','verify','dashboard','logout','forgot','reset','security','notifications','servicesMigration'] as $key) {
    if (!is_string($$key)) {
        fwrite(STDERR, "FAIL: missing Personal Accounts source: {$key}\n");
        exit(1);
    }
}

$checks = [
    'separate personal session cookie' => strpos($auth, "session_name('madokmukto_personal')") !== false,
    'separate personal session namespace' => strpos($auth, '$_SESSION[\'personal_user\']') !== false,
    'no Admin session coupling' => strpos($auth, 'admin_current_user(') === false && strpos($auth, 'admin_require_login(') === false && strpos($auth, 'admin_pdo(') === false,
    'secure cookie follows canonical HTTPS URL behind TLS proxy' => strpos($auth, 'parse_url($configuredBaseUrl, PHP_URL_SCHEME)') !== false && strpos($auth, 'strtolower((string) $_SERVER[\'HTTPS\']) !== \'off\'') !== false,
    'does not trust forwarded proto for cookie security' => strpos($auth, 'HTTP_X_FORWARDED_PROTO') === false,
    'dedicated personal user table' => strpos($migration, 'CREATE TABLE IF NOT EXISTS personal_users') !== false,
    'email verification token hash only' => strpos($migration, 'token_hash CHAR(64)') !== false && strpos($migration, 'token VARCHAR') === false,
    'verification expiry' => strpos($register, 'INTERVAL 24 HOUR') !== false,
    'UTF-8 code-point length validation helper' => strpos($auth, 'function personal_utf8_length(') !== false && strpos($register, 'personal_utf8_length($name) > 120') !== false && strpos($dashboard, 'personal_utf8_length($name) > 120') !== false,\n    'password reset stores token hashes' => strpos($servicesMigration, 'personal_password_resets') !== false && strpos($forgot, "hash('sha256',$token)") !== false,\n    'password reset generic response' => strpos($forgot, 'যদি এই ইমেইলে সক্রিয় অ্যাকাউন্ট থাকে') !== false,\n    'password reset token one-time and expiry' => strpos($reset, 'consumed_at IS NULL AND expires_at>NOW()') !== false,\n    'authenticated password change requires current password' => strpos($security, 'password_verify($current,$hash)') !== false,\n    'security history stores hashes not raw IP' => strpos($servicesMigration, 'ip_hash CHAR(64)') !== false && strpos($auth, "hash('sha256',$ip)") !== false,\n    'private notification ownership checks' => strpos($notifications, 'personal_user_id=:uid') !== false,\n    'password hashing on registration' => strpos($register, 'password_hash(') !== false,
    'password verification on login' => strpos($login, 'password_verify(') !== false,
    'registration CSRF' => strpos($register, 'personal_verify_csrf()') !== false,
    'login CSRF' => strpos($login, 'personal_verify_csrf()') !== false,
    'profile CSRF' => strpos($dashboard, 'personal_verify_csrf()') !== false,
    'POST-only CSRF logout' => strpos($logout, '$_SERVER[\'REQUEST_METHOD\'] !== \'POST\'') !== false && strpos($logout, 'personal_verify_csrf()') !== false,
    'one-time verification token consumption' => strpos($verify, 'consumed_at=NOW()') !== false,
    'email verification requires explicit POST confirmation' => strpos($verify, '$_SERVER[\'REQUEST_METHOD\'] === \'POST\'') !== false && strpos($verify, 'personal_verify_csrf()') !== false,
    'account status revalidation' => strpos($auth, 'status\'] !== \'active\'') !== false,
    'rate-limited registration and login' => strpos($register, "'account_register'") !== false && strpos($login, "'account_login'") !== false,
];

foreach ($checks as $name => $passed) {
    if (!$passed) {
        fwrite(STDERR, "FAIL: {$name}\n");
        exit(1);
    }
}
echo 'PASS: ' . count($checks) . " Personal Accounts security and separation contracts\n";
