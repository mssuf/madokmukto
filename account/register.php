<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/personal_auth.php';
if (personal_current_user()) { header('Location: /account/'); exit; }
$error = '';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!personal_verify_csrf()) {
        $error = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $pdo = personal_pdo();
        if (!personal_rate_limit_allow($pdo, 'account_register', 5, 3600)) {
            $error = 'এই নেটওয়ার্ক থেকে অতিরিক্ত অ্যাকাউন্ট তৈরির চেষ্টা হয়েছে। পরে আবার চেষ্টা করুন।';
        } else {
            $name = trim((string) ($_POST['display_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if ($name === '' || personal_utf8_length($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 190 || ($phone !== '' && !preg_match('/^[0-9+() .-]{7,30}$/', $phone))
                || strlen($password) < 12 || strlen($password) > 4096) {
                $error = 'নাম, ইমেইল, ফোন অথবা পাসওয়ার্ডের তথ্য সঠিক নয়। পাসওয়ার্ড কমপক্ষে ১২ অক্ষরের হতে হবে।';
            } else {
                $token = bin2hex(random_bytes(32));
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("INSERT INTO personal_users (display_name,email,phone,password_hash,status) VALUES (:name,:email,:phone,:hash,'pending')");
                    $stmt->execute(['name'=>$name,'email'=>$email,'phone'=>$phone !== '' ? $phone : null,'hash'=>password_hash($password, PASSWORD_DEFAULT)]);
                    $userId = (int) $pdo->lastInsertId();
                    $verify = $pdo->prepare('INSERT INTO personal_email_verifications (personal_user_id,token_hash,expires_at) VALUES (:id,:hash,DATE_ADD(NOW(), INTERVAL 24 HOUR))');
                    $verify->execute(['id'=>$userId,'hash'=>hash('sha256',$token)]);
                    $pdo->commit();
                    if (personal_send_verification($email,$name,$token)) {
                        $message = 'অ্যাকাউন্টের আবেদন গ্রহণ করা হয়েছে। ইমেইলে পাঠানো যাচাই লিংক ব্যবহার করে অ্যাকাউন্ট সক্রিয় করুন।';
                    } else {
                        error_log('Personal account verification email could not be sent for user id=' . $userId);
                        $message = 'অ্যাকাউন্টের আবেদন সংরক্ষিত হয়েছে, তবে যাচাই ইমেইল পাঠানো যায়নি। অ্যাকাউন্ট সক্রিয় হয়নি। ফাউন্ডেশনের সহায়তা নিন।';
                    }
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = $e->getCode() === '23000' ? 'এই ইমেইল দিয়ে ইতোমধ্যে অ্যাকাউন্ট রয়েছে।' : 'অ্যাকাউন্ট তৈরি করা যায়নি। পরে আবার চেষ্টা করুন।';
                    if ($e->getCode() !== '23000') error_log('Personal account registration failed: ' . $e->getMessage());
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Personal account registration failed: ' . $e->getMessage());
                    $error = 'অ্যাকাউন্ট তৈরি করা যায়নি। পরে আবার চেষ্টা করুন।';
                }
            }
        }
    }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ব্যক্তিগত অ্যাকাউন্ট তৈরি | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="/assets/css/admin-ui.css"></head><body><main class="container" style="max-width:560px;margin:40px auto;padding:24px"><h1>ব্যক্তিগত অ্যাকাউন্ট তৈরি</h1><p>সাধারণ সদস্যদের জন্য পৃথক অ্যাকাউন্ট। এটি Admin Account নয়।</p><?php if($error!==''):?><p role="alert"><?=personal_escape($error)?></p><?php endif;?><?php if($message!==''):?><p role="status"><?=personal_escape($message)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><label>পূর্ণ নাম<input name="display_name" maxlength="120" required></label><label>ইমেইল<input type="email" name="email" maxlength="190" autocomplete="email" required></label><label>ফোন (ঐচ্ছিক)<input name="phone" maxlength="30" autocomplete="tel"></label><label>পাসওয়ার্ড (কমপক্ষে ১২ অক্ষর)<input type="password" name="password" minlength="12" maxlength="4096" autocomplete="new-password" required></label><button type="submit">অ্যাকাউন্ট তৈরি করুন</button></form><p><a href="/account/login.php">ইতোমধ্যে অ্যাকাউন্ট আছে? লগইন</a></p><p><a href="/">মূল ওয়েবসাইট</a></p></main></body></html>
