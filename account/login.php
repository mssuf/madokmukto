<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/personal_auth.php';
if (personal_current_user()) { header('Location: /account/'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!personal_verify_csrf()) {
        $error = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করুন।';
    } else {
        $pdo = personal_pdo();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if (!personal_rate_limit_allow($pdo, 'account_login', 10, 900)) {
            $error = 'অতিরিক্ত চেষ্টা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) && $password !== '') {
            $stmt = $pdo->prepare('SELECT id,display_name,email,phone,password_hash,status,password_changed_at FROM personal_users WHERE email=:email LIMIT 1');
            $stmt->execute(['email'=>$email]);
            $user = $stmt->fetch();
            if ($user && $user['status'] === 'active' && password_verify($password,(string)$user['password_hash'])) {
                $update = $pdo->prepare('UPDATE personal_users SET last_login_at=NOW() WHERE id=:id');
                $update->execute(['id'=>(int)$user['id']]);
                personal_security_event($pdo,(int)$user['id'],'login','ব্যক্তিগত অ্যাকাউন্টে লগইন');
                session_regenerate_id(true);
                $_SESSION['personal_user'] = ['id'=>(int)$user['id'],'display_name'=>(string)$user['display_name'],'email'=>(string)$user['email'],'phone'=>(string)($user['phone'] ?? ''),'password_changed_at'=>(string)($user['password_changed_at'] ?? '')];
                $_SESSION['personal_csrf'] = bin2hex(random_bytes(32));
                header('Location: /account/'); exit;
            }
            usleep(250000);
            $error = 'লগইন তথ্য সঠিক নয় অথবা ইমেইল যাচাই/অ্যাকাউন্ট সক্রিয় করা হয়নি।';
        } else {
            $error = 'ইমেইল ও পাসওয়ার্ড সঠিকভাবে লিখুন।';
        }
    }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ব্যক্তিগত অ্যাকাউন্ট লগইন</title><link rel="stylesheet" href="/assets/css/admin-ui.css"></head><body><main style="max-width:480px;margin:48px auto;padding:24px"><h1>ব্যক্তিগত অ্যাকাউন্ট লগইন</h1><?php if($error!==''):?><p role="alert"><?=personal_escape($error)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><label>ইমেইল<input type="email" name="email" autocomplete="username" required></label><label>পাসওয়ার্ড<input type="password" name="password" autocomplete="current-password" required></label><button type="submit">লগইন</button></form><p><a href="/account/forgot-password.php">পাসওয়ার্ড ভুলে গেছেন?</a></p><p><a href="/account/register.php">নতুন অ্যাকাউন্ট তৈরি</a></p></main></body></html>
