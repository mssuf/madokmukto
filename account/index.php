<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/personal_auth.php';
$user = personal_require_login();
$unreadStmt = personal_pdo()->prepare('SELECT COUNT(*) FROM personal_notifications WHERE personal_user_id=:id AND read_at IS NULL');
$unreadStmt->execute(['id'=>(int)$user['id']]);
$unreadCount = (int)$unreadStmt->fetchColumn();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!personal_verify_csrf()) {
        $error = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে।';
    } else {
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || personal_utf8_length($name) > 120 || ($phone !== '' && !preg_match('/^[0-9+() .-]{7,30}$/',$phone))) {
            $error = 'নাম অথবা ফোন নম্বর সঠিক নয়।';
        } else {
            $stmt = personal_pdo()->prepare('UPDATE personal_users SET display_name=:name,phone=:phone WHERE id=:id AND status=\'active\'');
            $stmt->execute(['name'=>$name,'phone'=>$phone !== '' ? $phone : null,'id'=>(int)$user['id']]);
            $success = 'প্রোফাইল আপডেট হয়েছে।';
            $user['display_name']=$name; $user['phone']=$phone;
            $_SESSION['personal_user']=$user;
        }
    }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>আমার অ্যাকাউন্ট | মাদকমুক্ত ফাউন্ডেশন</title></head><body><main style="max-width:680px;margin:40px auto;padding:24px"><nav><a href="/account/">ড্যাশবোর্ড</a> | <a href="/account/security.php">অ্যাকাউন্ট নিরাপত্তা</a> | <a href="/account/notifications.php">নোটিফিকেশন (<?= $unreadCount ?> অপঠিত)</a></nav><h1>আমার ব্যক্তিগত অ্যাকাউন্ট</h1><p><a href="/account/finance.php">ব্যক্তিগত আয়-ব্যয় ও হিসাবরক্ষণ ড্যাশবোর্ড</a></p><p>স্বাগতম, <?=personal_escape($user['display_name'])?></p><?php if($error!==''):?><p role="alert"><?=personal_escape($error)?></p><?php endif;?><?php if($success!==''):?><p role="status"><?=personal_escape($success)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><label>নাম<input name="display_name" maxlength="120" value="<?=personal_escape($user['display_name'])?>" required></label><label>ইমেইল<input value="<?=personal_escape($user['email'])?>" disabled></label><label>ফোন<input name="phone" maxlength="30" value="<?=personal_escape($user['phone'])?>"></label><button type="submit">প্রোফাইল সংরক্ষণ</button></form><form method="post" action="/account/logout.php"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><button type="submit">লগআউট</button></form></main></body></html>
