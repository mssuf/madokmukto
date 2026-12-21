<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/personal_auth.php';
$message = '';
$verified = false;
$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$validFormat = preg_match('/^[a-f0-9]{64}$/', $token) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!personal_verify_csrf() || !$validFormat) {
        $message = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে অথবা যাচাই লিংকটি সঠিক নয়।';
    } else {
        $pdo = personal_pdo();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id,personal_user_id FROM personal_email_verifications WHERE token_hash=:hash AND consumed_at IS NULL AND expires_at>NOW() LIMIT 1 FOR UPDATE');
            $stmt->execute(['hash'=>hash('sha256',$token)]);
            $record = $stmt->fetch();
            if ($record) {
                $activate = $pdo->prepare("UPDATE personal_users SET status='active',email_verified_at=NOW() WHERE id=:id AND status='pending'");
                $activate->execute(['id'=>(int)$record['personal_user_id']]);
                if ($activate->rowCount() === 1) {
                    $consume = $pdo->prepare('UPDATE personal_email_verifications SET consumed_at=NOW() WHERE id=:id');
                    $consume->execute(['id'=>(int)$record['id']]);
                    $pdo->commit();
                    $verified = true;
                    $message = 'ইমেইল যাচাই সফল হয়েছে। এখন ব্যক্তিগত অ্যাকাউন্টে লগইন করতে পারবেন।';
                } else {
                    $pdo->rollBack();
                    $message = 'অ্যাকাউন্টটি ইতোমধ্যে সক্রিয় অথবা যাচাই করা যাচ্ছে না।';
                }
            } else {
                $pdo->rollBack();
                $message = 'যাচাই লিংকটি মেয়াদোত্তীর্ণ অথবা ইতোমধ্যে ব্যবহার করা হয়েছে।';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Personal account email verification failed: ' . $e->getMessage());
            $message = 'এই মুহূর্তে ইমেইল যাচাই করা যাচ্ছে না। পরে আবার চেষ্টা করুন।';
        }
    }
} elseif ($validFormat) {
    $check = personal_pdo()->prepare('SELECT id FROM personal_email_verifications WHERE token_hash=:hash AND consumed_at IS NULL AND expires_at>NOW() LIMIT 1');
    $check->execute(['hash'=>hash('sha256',$token)]);
    if ($check->fetchColumn()) {
        $message = 'ইমেইল ঠিকানা যাচাই করতে নিচের বোতামটি চাপুন।';
    } else {
        $message = 'যাচাই লিংকটি মেয়াদোত্তীর্ণ অথবা ইতোমধ্যে ব্যবহার করা হয়েছে।';
    }
} else {
    $message = 'যাচাই লিংকটি সঠিক নয়।';
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title>ইমেইল যাচাই</title></head><body><main style="max-width:600px;margin:48px auto;padding:24px"><h1>ইমেইল যাচাই</h1><p role="status"><?=personal_escape($message)?></p><?php if(!$verified && $_SERVER['REQUEST_METHOD'] !== 'POST' && $validFormat && strpos($message,'বোতামটি') !== false):?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><input type="hidden" name="token" value="<?=personal_escape($token)?>"><button type="submit">ইমেইল যাচাই নিশ্চিত করুন</button></form><?php endif;?><a href="/account/login.php">লগইন</a></main></body></html>
