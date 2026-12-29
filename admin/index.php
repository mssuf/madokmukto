<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';

if (($_GET['page'] ?? '') === 'dashboard') {
    require __DIR__ . '/dashboard.php';
    exit;
}

if (admin_current_user()) {
    header('Location: index.php?page=dashboard');
    exit;
}

$error = '';

// Show a safe database readiness check on the login page. The public homepage
// intentionally degrades gracefully when database content is unavailable, so
// its HTTP 200 response alone cannot confirm that PDO and the schema are ready.
$databaseStatusClass = 'error';
$databaseStatusText = 'ডেটাবেজ সংযোগ পাওয়া যায়নি। হোস্টিং কনফিগারেশন পরীক্ষা করুন।';
try {
    $pdo = admin_pdo();
    $requiredTableNames = [
        'admin_users', 'admin_login_limits', 'audit_logs', 'site_settings', 'site_menu_items',
        'pages', 'news_posts', 'activities', 'members', 'volunteers',
        'donations', 'finance_transactions', 'contact_messages',
        'media_gallery', 'finance_adjustment_requests', 'donation_payment_channels', 'donation_payment_submissions', 'campaigns', 'public_rate_limits',
    ];
    $tableCheck = $pdo->prepare(
        "SELECT table_name FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN (
             'admin_users', 'admin_login_limits', 'audit_logs', 'site_settings', 'site_menu_items',
             'pages', 'news_posts', 'activities', 'members', 'volunteers',
             'donations', 'finance_transactions', 'contact_messages',
             'media_gallery', 'finance_adjustment_requests', 'donation_payment_channels', 'donation_payment_submissions', 'campaigns', 'public_rate_limits'
           )"
    );
    $tableCheck->execute();
    $existingTableNames = $tableCheck->fetchAll(PDO::FETCH_COLUMN);
    $missingTableNames = array_values(array_diff($requiredTableNames, $existingTableNames));
    if (!$missingTableNames) {
        $databaseStatusClass = 'ok';
        $databaseStatusText = 'ডেটাবেজ সংযোগ সক্রিয় এবং প্রয়োজনীয় টেবিল প্রস্তুত।';
    } else {
        $databaseStatusClass = 'warn';
        $databaseStatusText = 'ডেটাবেজ সংযুক্ত। তবে এই টেবিলগুলো তৈরি হয়নি: ' . implode(', ', $missingTableNames) . '। নিরাপদ ইনস্টলেশন/স্কিমা আপডেট প্রয়োজন।';
    }
} catch (Throwable $exception) {
    error_log('Madokmukto database readiness check failed: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'ইমেইল ও পাসওয়ার্ড সঠিকভাবে লিখুন।';
        } else {
            try {
                $pdo = admin_pdo();
                $buckets = admin_login_buckets($email);
                if (admin_login_is_limited($pdo, $buckets)) {
                    $error = 'অতিরিক্ত ভুল চেষ্টার কারণে সাময়িকভাবে লগইন বন্ধ আছে। ১৫ মিনিট পর আবার চেষ্টা করুন।';
                } else {
                $stmt = $pdo->prepare(
                    "SELECT id, name, email, password_hash, role, status
                     FROM admin_users WHERE email = :email LIMIT 1"
                );
                $stmt->execute(['email' => $email]);
                $account = $stmt->fetch();
                if ($account && $account['status'] === 'active'
                    && password_verify($password, (string) $account['password_hash'])) {
                    $pdo->beginTransaction();
                    try {
                        $update = $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id');
                        $update->execute(['id' => (int) $account['id']]);
                        admin_audit_required($pdo, (int) $account['id'], 'admin_login', 'admin_user', (int) $account['id']);
                        $pdo->commit();
                    } catch (Throwable $auditError) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        throw $auditError;
                    }
                    admin_login_clear_limits($pdo, $buckets);
                    session_regenerate_id(true);
                    $_SESSION['admin_user'] = [
                        'id' => (int) $account['id'],
                        'name' => (string) $account['name'],
                        'email' => (string) $account['email'],
                        'role' => (string) $account['role'],
                        'password_fingerprint' => hash('sha256', (string) $account['password_hash']),
                    ];
                    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
                    header('Location: index.php?page=dashboard');
                    exit;
                }
                admin_login_record_failure($pdo, $buckets);
                usleep(350000);
                $error = 'লগইন তথ্য সঠিক নয় অথবা অ্যাকাউন্ট সক্রিয় নয়।';
                }
            } catch (Throwable $exception) {
                error_log('Madokmukto admin login error: ' . $exception->getMessage());
                $error = 'লগইন সেবা এখন পাওয়া যাচ্ছে না। সার্ভার কনফিগারেশন পরীক্ষা করুন।';
            }
        }
    }
}

?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"><link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2"><link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2">
<title>অ্যাডমিন লগইন | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;background:linear-gradient(135deg,#edf3eb,#f8faf6);font-family:system-ui,"Noto Sans Bengali",sans-serif;color:#17372e}
.panel{width:min(100%,430px);background:#fff;border:1px solid #e0e9df;border-radius:20px;padding:32px;box-shadow:0 20px 60px #153d2b12}
.mark{width:54px;height:54px;border-radius:16px;background:#103b31;color:#c9e879;display:grid;place-items:center;overflow:hidden}.mark img{display:block;width:100%;height:100%;object-fit:cover}
h1{font-size:25px;margin:18px 0 4px}p{color:#718078;margin:0 0 24px;line-height:1.6}
label{display:block;font-weight:650;margin:16px 0 7px}input{width:100%;padding:13px 14px;border:1px solid #d5e0d5;border-radius:10px;font:inherit}input:focus{outline:3px solid #c9e87966;border-color:#73984a}
button{width:100%;border:0;border-radius:10px;background:#176344;color:#fff;padding:14px;font:inherit;font-weight:750;margin-top:22px;cursor:pointer}
.error{background:#fff0ec;color:#943d2a;padding:12px;border-radius:9px;margin:16px 0}.status{padding:10px 12px;border-radius:9px;margin:14px 0;font-size:13px;line-height:1.5}.status.ok{background:#eaf7ed;color:#205b32}.status.warn{background:#fff7df;color:#765514}.status.error{background:#fff0ec;color:#943d2a}.foot{font-size:12px;margin-top:20px;color:#829087}
</style>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
</head>
<body><main class="panel">
<div class="mark"><img src="../assets/images/foundation-mark.svg?v=20261214-brand2" width="54" height="54" alt="মাদকমুক্ত ফাউন্ডেশন"></div><h1>অ্যাডমিন লগইন</h1><p>মাদকমুক্ত ফাউন্ডেশন প্রশাসনিক প্যানেল</p>
<div class="status <?= admin_escape($databaseStatusClass) ?>" role="status"><?= admin_escape($databaseStatusText) ?></div>
<?php if ($error !== ''): ?><div class="error" role="alert"><?= admin_escape($error) ?></div><?php endif; ?>
<form method="post" autocomplete="on">
<input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>">
<label for="email">ইমেইল ঠিকানা</label><input id="email" name="email" type="email" maxlength="190" autocomplete="username" required>
<label for="password">পাসওয়ার্ড</label><input id="password" name="password" type="password" autocomplete="current-password" required>
<button type="submit">নিরাপদে লগইন করুন</button>
</form><div class="foot">শুধুমাত্র অনুমোদিত প্রশাসকদের জন্য।</div>
</main></body></html>
