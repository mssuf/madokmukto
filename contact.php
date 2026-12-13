<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
session_start();
if (empty($_SESSION['public_csrf'])) $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
function ce(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$error = ''; $success = '';
try {
    $pdo = require __DIR__ . '/includes/db.php';
    require_once __DIR__ . '/includes/public_rate_limit.php';
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(30) NULL,
        subject VARCHAR(180) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
        ip_hash CHAR(64) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_contact_status_date (status, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string)($_POST['csrf'] ?? '');
        if ($token === '' || !hash_equals((string)$_SESSION['public_csrf'], $token)) {
            throw new InvalidArgumentException('নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
        }
        if (trim((string)($_POST['website'] ?? '')) !== '') throw new InvalidArgumentException('অনুরোধটি গ্রহণ করা যায়নি।');
        if (!public_rate_limit_allow($pdo, 'contact', 30, 600)) throw new InvalidArgumentException('এই নেটওয়ার্ক থেকে সাময়িকভাবে অনেক বার্তা পাঠানো হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
        if (!empty($_SESSION['contact_sent_at']) && time() - (int)$_SESSION['contact_sent_at'] < 30) {
            throw new InvalidArgumentException('অনুগ্রহ করে ৩০ সেকেন্ড পর আবার বার্তা পাঠান।');
        }
        $name = trim((string)($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150 || $subject === '' || mb_strlen($subject) > 180 || $message === '' || mb_strlen($message) > 5000) throw new InvalidArgumentException('নাম, বিষয় ও বার্তা সঠিকভাবে পূরণ করুন।');
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) throw new InvalidArgumentException('ইমেইল ঠিকানা সঠিক নয়।');
        if (mb_strlen($phone) > 30) throw new InvalidArgumentException('মোবাইল নম্বর সঠিক নয়।');
        $q = $pdo->prepare('INSERT INTO contact_messages(full_name,email,phone,subject,message,ip_hash) VALUES(:name,:email,:phone,:subject,:message,:ip)');
        $q->execute(['name'=>$name,'email'=>$email !== '' ? $email : null,'phone'=>$phone !== '' ? $phone : null,'subject'=>$subject,'message'=>$message,'ip'=>hash('sha256',(string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'))]);
        $_SESSION['contact_sent_at'] = time();
        $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
        $success = 'আপনার বার্তা গ্রহণ করা হয়েছে। ফাউন্ডেশনের পক্ষ থেকে প্রয়োজন অনুযায়ী যোগাযোগ করা হবে।';
    }
} catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
catch (Throwable $e) { error_log('Contact form: '.$e->getMessage()); $error = 'এই মুহূর্তে বার্তা পাঠানো যাচ্ছে না। অনুগ্রহ করে info@madokmuktofoundation.com ঠিকানায় ইমেইল করুন।'; }
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="google-site-verification" content="rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="index,follow"><meta name="description" content="মাদকমুক্ত ফাউন্ডেশনের সঙ্গে যোগাযোগ করুন। ভূটিয়ারকোনা বাজার, মাওহা ইউনিয়ন, গৌরীপুর, ময়মনসিংহ।"><link rel="canonical" href="https://madokmuktofoundation.com/contact.php"><meta property="og:type" content="website"><meta property="og:site_name" content="Madokmukto Foundation"><meta property="og:title" content="যোগাযোগ | মাদকমুক্ত ফাউন্ডেশন"><meta property="og:description" content="মাদকমুক্ত ফাউন্ডেশনের সঙ্গে যোগাযোগ করুন। ভূটিয়ারকোনা বাজার, মাওহা ইউনিয়ন, গৌরীপুর, ময়মনসিংহ।"><meta property="og:url" content="https://madokmuktofoundation.com/contact.php"><meta name="twitter:card" content="summary"><title>যোগাযোগ | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2"><link rel="stylesheet" href="assets/css/layout-fix.css?v=20261209"><style>.form-page{max-width:850px;margin:55px auto;padding:0 20px}.form-panel{background:#fff;border:1px solid #e2eae1;border-radius:18px;padding:clamp(20px,4vw,36px);box-shadow:0 12px 35px #173d2c0a}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.form-panel label{display:block;font-weight:650;margin:12px 0 6px}.form-panel input,.form-panel textarea{width:100%;padding:13px;border:1px solid #d5e0d5;border-radius:10px;font:inherit}.form-panel textarea{min-height:150px}.form-panel button{margin-top:18px;border:0;border-radius:10px;background:#176344;color:#fff;padding:13px 22px;font:inherit;font-weight:700}.notice{padding:13px 15px;border-radius:10px;margin:15px 0}.ok{background:#eaf7ed;color:#205b32}.bad{background:#fff0ec;color:#943d2a}.hp{position:absolute;left:-10000px}@media(max-width:600px){.form-grid{grid-template-columns:1fr}}</style><link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"><link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2"><link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2"></head><body><header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.php"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · EST. 2015</small></span></a><a class="nav-cta" href="index.php">হোমপেজ</a></div></header><main class="form-page"><p><a href="index.php">← হোমপেজ</a></p><h1>যোগাযোগ করুন</h1><p>প্রশ্ন, পরামর্শ, সহযোগিতা বা নতুন উদ্যোগের প্রস্তাব আমাদের জানান।</p><?php if($success!==''):?><div class="notice ok"><?=ce($success)?></div><?php endif;?><?php if($error!==''):?><div class="notice bad"><?=ce($error)?></div><?php endif;?><section class="form-panel"><form method="post" action="contact.php"><input type="hidden" name="csrf" value="<?=ce((string)$_SESSION['public_csrf'])?>"><div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div><div class="form-grid"><div><label for="full_name">আপনার নাম *</label><input id="full_name" name="full_name" maxlength="150" required></div><div><label for="phone">মোবাইল নম্বর</label><input id="phone" name="phone" maxlength="30" inputmode="tel"></div><div><label for="email">ইমেইল</label><input id="email" name="email" type="email" maxlength="190"></div><div><label for="subject">বার্তার বিষয় *</label><input id="subject" name="subject" maxlength="180" required></div></div><label for="message">আপনার বার্তা *</label><textarea id="message" name="message" maxlength="5000" required></textarea><button type="submit">বার্তা পাঠান</button></form></section><p>ইমেইল: <a href="mailto:info@madokmuktofoundation.com">info@madokmuktofoundation.com</a></p></main><footer class="site-footer"><div class="container footer-bottom"><p>© <?=date('Y')?> মাদকমুক্ত ফাউন্ডেশন</p><a href="privacy.php">গোপনীয়তা নীতি</a></div></footer></body></html>