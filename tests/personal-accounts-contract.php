<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$files = array(
 'auth'=>'includes/personal_auth.php',
 'migration'=>'database/migrations/035_personal_accounts.sql',
 'servicesMigration'=>'database/migrations/036_personal_account_services.sql',
 'register'=>'account/register.php',
 'login'=>'account/login.php',
 'verify'=>'account/verify.php',
 'dashboard'=>'account/index.php',
 'logout'=>'account/logout.php',
 'forgot'=>'account/forgot-password.php',
 'reset'=>'account/reset-password.php',
 'security'=>'account/security.php',
 'notifications'=>'account/notifications.php',\n 'admin'=>'admin/personal-accounts.php'
);
$source = array();
foreach ($files as $key=>$path) {
 $source[$key] = file_get_contents($root.'/'.$path);
 if (!is_string($source[$key])) {
  fwrite(STDERR, "FAIL: missing source ".$path.PHP_EOL);
  exit(1);
 }
}
$checks = array(
 'separate personal session cookie' => strpos($source['auth'], "session_name('madokmukto_personal')") !== false,
 'no Admin session coupling' => strpos($source['auth'],'admin_current_user(') === false && strpos($source['auth'],'admin_pdo(') === false,
 'dedicated personal identity table' => strpos($source['migration'],'CREATE TABLE IF NOT EXISTS personal_users') !== false,
 'hashed email verification token' => strpos($source['migration'],'token_hash CHAR(64)') !== false,
 'UTF-8 character count in registration and profile' => strpos($source['auth'],'function personal_utf8_length(') !== false && strpos($source['register'],'personal_utf8_length($name) > 120') !== false && strpos($source['dashboard'],'personal_utf8_length($name) > 120') !== false,
 'registration and login CSRF' => strpos($source['register'],'personal_verify_csrf()') !== false && strpos($source['login'],'personal_verify_csrf()') !== false,
 'explicit POST email verification' => strpos($source['verify'], "REQUEST_METHOD'] === 'POST'") !== false && strpos($source['verify'],'personal_verify_csrf()') !== false,
 'one-time verification token consumption' => strpos($source['verify'],'consumed_at=NOW()') !== false,
 'POST-only logout' => strpos($source['logout'], "REQUEST_METHOD'] !== 'POST'") !== false,
 'password reset table and hashed token' => strpos($source['servicesMigration'],'personal_password_resets') !== false && strpos($source['forgot'],"hash('sha256',$token)") !== false,
 'password reset generic response' => strpos($source['forgot'],'যদি এই ইমেইলে সক্রিয় অ্যাকাউন্ট থাকে') !== false,
 'password reset expiry and one-time check' => strpos($source['reset'],'consumed_at IS NULL AND expires_at>NOW()') !== false,
 'password change verifies current password' => strpos($source['security'],'password_verify($current,$hash)') !== false,
 'security history hashes network identifiers' => strpos($source['servicesMigration'],'ip_hash CHAR(64)') !== false && strpos($source['auth'],"hash('sha256',$ip)") !== false,
 'notification ownership is user-scoped' => strpos($source['notifications'],'personal_user_id=:uid') !== false,
 'password update invalidates older sessions' => strpos($source['auth'],"password_changed_at") !== false && strpos($source['reset'],'password_changed_at=NOW()') !== false,
 'admin personal account management is super-admin gated' => strpos($source['admin'], "admin_require_permission($admin,'admin_users.manage')") !== false,\n 'admin cannot activate unverified accounts' => strpos($source['admin'], 'email_verified_at') !== false,\n 'admin notification write is CSRF protected' => strpos($source['admin'], 'admin_verify_csrf()') !== false,\n 'rate-limited registration and login' => strpos($source['register'],"'account_register'") !== false && strpos($source['login'],"'account_login'") !== false
);
foreach ($checks as $name=>$passed) {
 if (!$passed) {
  fwrite(STDERR, 'FAIL: '.$name.PHP_EOL);
  exit(1);
 }
}
echo 'PASS: '.count($checks).' Personal Accounts security contracts'.PHP_EOL;
