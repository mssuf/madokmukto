<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
http_response_code(404);
$lang = isset($_GET['lang']) && $_GET['lang'] === 'en' ? 'en' : 'bn';
$isEnglish = $lang === 'en';
?><!doctype html>
<html lang="<?php echo $isEnglish ? 'en' : 'bn'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,follow">
<meta name="theme-color" content="#103b31">
<title><?php echo $isEnglish ? 'Page not found' : 'পৃষ্ঠা পাওয়া যায়নি'; ?> | Madokmukto Foundation</title>
<link rel="stylesheet" href="/assets/css/style.css?v=20261213-ui1">
<link rel="stylesheet" href="/assets/css/layout-fix.css?v=20261209">
<style>
.error-page{min-height:72vh;display:grid;place-items:center;text-align:center;padding:64px 20px}
.error-card{max-width:620px;background:#fff;border:1px solid #e4ebe6;border-radius:24px;padding:clamp(28px,6vw,56px);box-shadow:0 20px 60px rgba(16,59,49,.08)}
.error-code{font-size:clamp(64px,14vw,112px);font-weight:800;line-height:1;color:#276744;letter-spacing:-.06em}
.error-card h1{font-size:clamp(25px,5vw,36px);margin:18px 0 10px}
.error-card p{color:#65766d;line-height:1.8;margin-bottom:26px}
.error-home{display:inline-flex;align-items:center;justify-content:center;padding:13px 22px;border-radius:999px;background:#103b31;color:#fff;text-decoration:none;font-weight:700}
</style>
<link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"><link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2"><link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2"></head>
<body>
<main class="error-page"><section class="error-card">
<div class="error-code">404</div>
<h1><?php echo $isEnglish ? 'This page could not be found' : 'দুঃখিত, পৃষ্ঠাটি খুঁজে পাওয়া যায়নি'; ?></h1>
<p><?php echo $isEnglish ? 'The address may be incorrect, or the page may have moved.' : 'আপনার চাওয়া ঠিকানাটি ভুল হতে পারে অথবা পৃষ্ঠাটি সরিয়ে নেওয়া হয়েছে।'; ?></p>
<a class="error-home" href="/"><?php echo $isEnglish ? 'Return to homepage' : 'হোমপেজে ফিরে যান'; ?> ↗</a>
</section></main></body></html>
