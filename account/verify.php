<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/personal_auth.php';
$message = 'যাচাই লিংকটি সঠিক নয়, মেয়াদ শেষ হয়েছে অথবা ইতোমধ্যে ব্যবহার করা হয়েছে।';
$token = (string) ($_GET['token'] ?? '');
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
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
                $message = 'ইমেইল যাচাই সফল হয়েছে। এখন ব্যক্তিগত অ্যাকাউন্টে লগইন করতে পারবেন।';
            } else {
                $pdo->rollBack();
            }
        } else {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Personal account email verification failed: ' . $e->getMessage());
    }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ইমেইল যাচাই</title></head><body><main style="max-width:600px;margin:48px auto;padding:24px"><h1>ইমেইল যাচাই</h1><p role="status"><?=personal_escape($message)?></p><a href="/account/login.php">লগইন</a></main></body></html>
