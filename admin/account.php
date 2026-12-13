<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
$pdo = admin_pdo();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        try {
            $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id=:id AND status="active" LIMIT 1');
            $stmt->execute(['id' => (int) $user['id']]);
            $hash = $stmt->fetchColumn();
            if (!$hash || !password_verify($current, (string) $hash)) {
                throw new InvalidArgumentException('বর্তমান পাসওয়ার্ড সঠিক নয়।');
            }
            if (strlen($new) < 12 || strlen($new) > 72 || $new !== $confirm || $new === $current) {
                throw new InvalidArgumentException('নতুন পাসওয়ার্ড ১২–৭২ বাইটের হতে হবে, নিশ্চিতকরণের সঙ্গে মিলতে হবে এবং আগের পাসওয়ার্ডের মতো হওয়া যাবে না।');
            }
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            $update = $pdo->prepare('UPDATE admin_users SET password_hash=:hash WHERE id=:id');
            $update->execute(['hash' => $newHash, 'id' => (int) $user['id']]);
            admin_audit_required($pdo, (int) $user['id'], 'admin_password_changed', 'admin_user', (int) $user['id']);
            $pdo->commit();
            $_SESSION['admin_user']['password_fingerprint'] = hash('sha256', $newHash);
            session_regenerate_id(true);
            $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
            $success = 'আপনার পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে।';
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin password change: ' . $exception->getMessage());
            $error = 'পাসওয়ার্ড পরিবর্তন করা যায়নি। পরে আবার চেষ্টা করুন।';
        }
    }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>আমার অ্যাকাউন্ট | মাদকমুক্ত ফাউন্ডেশন</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(620px,calc(100% - 28px));margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{color:#fff;float:right}main{padding:25px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px}label{display:block;font-weight:650;margin:14px 0 6px}input{width:100%;padding:12px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}button{background:#176344;color:#fff;border:0;border-radius:8px;padding:12px 16px;font:inherit;font-weight:700;margin-top:18px}.msg{padding:11px;border-radius:8px;background:#eaf7ed;margin:12px 0}.err{background:#fff0ec;color:#943d2a}.muted{font-size:13px;color:#718078;line-height:1.6}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"><link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2"><link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2"></head><body class="admin-module-page"><?php admin_render_header($user, 'আমার অ্যাকাউন্ট', 'account'); ?><main class="wrap"><section class="panel"><h1>পাসওয়ার্ড পরিবর্তন</h1><p class="muted">নিরাপত্তার জন্য বর্তমান পাসওয়ার্ড দিন এবং নতুন পাসওয়ার্ড ১২–৭২ বাইটের রাখুন।</p>
<?php if($error!==''):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?><?php if($success!==''):?><div class="msg"><?=admin_escape($success)?></div><?php endif;?>
<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><label>বর্তমান পাসওয়ার্ড</label><input type="password" name="current_password" autocomplete="current-password" required><label>নতুন পাসওয়ার্ড</label><input type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password" required><label>নতুন পাসওয়ার্ড নিশ্চিত করুন</label><input type="password" name="confirm_password" minlength="12" maxlength="72" autocomplete="new-password" required><button type="submit">পাসওয়ার্ড পরিবর্তন করুন</button></form><section class="account-logout-panel" aria-labelledby="logout-title"><h2 id="logout-title">সেশন ব্যবস্থাপনা</h2><p>কাজ শেষ হলে নিরাপদে অ্যাডমিন অ্যাকাউন্ট থেকে বের হয়ে যান।</p><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><button type="submit">নিরাপদে লগআউট</button></form></section></section></main></body></html>