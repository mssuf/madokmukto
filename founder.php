<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/site_menu.php';

$settings = madokmukto_public_site_settings();
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang'];
}
$lang = isset($_SESSION['site_lang']) && in_array($_SESSION['site_lang'], ['bn', 'en'], true)
    ? $_SESSION['site_lang'] : $settings['default_language'];
if (!in_array($lang, ['bn', 'en'], true)) $lang = 'bn';
function founder_e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$bn = $lang === 'bn';
$headerMenu = madokmukto_site_menu_items('header');
$footerMenu = madokmukto_site_menu_items('footer');
$canonical = 'https://madokmuktofoundation.com/founder.php';
$title = $bn ? 'প্রতিষ্ঠাতা পরিচিতি | অনিক আহমেদ মানিক | মাদকমুক্ত ফাউন্ডেশন' : 'Founder Profile | Anik Ahmed Manik | Madokmukto Foundation';
$description = $bn
    ? 'মাদকমুক্ত ফাউন্ডেশনের প্রতিষ্ঠাতা অনিক আহমেদ মানিকের পরিচিতি, সংগঠন গঠনের লক্ষ্য ও সামাজিক উদ্যোগ সম্পর্কে জানুন।'
    : 'Learn about Anik Ahmed Manik, founder of Madokmukto Foundation, and the foundation’s community-focused mission.';
?>
<!doctype html>
<html lang="<?= founder_e($lang) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?= founder_e($description) ?>">
<meta name="theme-color" content="#0b6841">
<meta name="robots" content="index,follow">
<meta property="og:type" content="profile">
<meta property="og:title" content="<?= founder_e($title) ?>">
<meta property="og:description" content="<?= founder_e($description) ?>">
<meta property="og:url" content="<?= founder_e($canonical) ?>">
<link rel="canonical" href="<?= founder_e($canonical) ?>">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2">
<link rel="stylesheet" href="assets/css/ui-modernization.css?v=20261214-homepage-v1">
<link rel="stylesheet" href="assets/css/layout-fix.css?v=20261213-sticky1">
<title><?= founder_e($title) ?></title>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => 'অনিক আহমেদ মানিক',
    'jobTitle' => 'প্রতিষ্ঠাতা',
    'worksFor' => ['@type' => 'NGO', 'name' => $settings['site_name_bn'], 'url' => 'https://madokmuktofoundation.com/'],
    'url' => $canonical,
    'description' => $description
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<style>
.founder-hero{padding:76px 0 68px;background:radial-gradient(circle at 15% 20%,rgba(52,190,117,.22),transparent 32%),linear-gradient(130deg,#082c3b,#0b5948);color:#fff}
.founder-hero-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(220px,.8fr);gap:48px;align-items:center}
.founder-kicker{display:inline-block;padding:7px 14px;border:1px solid rgba(255,255,255,.28);border-radius:999px;color:#d4f6df;font-weight:600}
.founder-hero h1{font-size:clamp(2.2rem,5vw,3.8rem);line-height:1.22;margin:18px 0 12px;color:#fff}
.founder-hero p{max-width:700px;color:rgba(255,255,255,.88);font-size:1.12rem}
.founder-mark{width:220px;height:220px;margin:auto;border-radius:38px;display:grid;place-items:center;background:linear-gradient(145deg,rgba(255,255,255,.18),rgba(255,255,255,.06));border:1px solid rgba(255,255,255,.3);box-shadow:0 24px 60px rgba(0,0,0,.22);font-size:3.5rem;font-weight:700;color:#fff}
.founder-content{padding:64px 0}
.founder-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:26px}
.founder-card{background:#fff;border:1px solid #e5eee9;border-radius:22px;padding:30px;box-shadow:0 14px 36px rgba(10,48,37,.06)}
.founder-card h2{margin:0 0 14px;color:#103b31;font-size:1.45rem}
.founder-card p{color:#52645d;line-height:1.9}
.founder-facts{display:grid;gap:12px;margin-top:18px}
.founder-fact{padding:14px 16px;border-radius:14px;background:#f1f8f4;color:#23483a}
.founder-cta{margin-top:28px;padding:24px;border-radius:20px;background:#103b31;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.founder-cta a{color:#103b31;background:#fff;border-radius:999px;padding:11px 20px;font-weight:700;text-decoration:none}
@media(max-width:720px){.founder-hero{padding:52px 0}.founder-hero-grid,.founder-grid{grid-template-columns:1fr}.founder-mark{width:150px;height:150px;border-radius:28px;font-size:2.7rem;grid-row:1}.founder-content{padding:42px 0}.founder-card{padding:22px}}
</style>
</head>
<body>
<a class="skip-link" href="#main-content"><?= $bn ? 'মূল কনটেন্টে যান' : 'Skip to content' ?></a>
<div class="utility-bar"><div class="container utility-inner"><span><?= founder_e($bn ? $settings['address_bn'] : $settings['address_en']) ?></span><span><?= $bn ? 'অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন' : 'Non-political · Volunteer-led · Social development' ?></span></div></div>
<header class="site-header"><div class="container nav-wrap">
<a class="brand" href="/"><span class="brand-mark"><img src="assets/images/foundation-mark.svg?v=20261214-brand2" width="49" height="49" alt=""></span><span class="brand-name"><?= founder_e($settings['site_name_bn']) ?> <small>FOUNDATION · EST. <?= founder_e($settings['established_year']) ?></small></span></a>
<button class="menu-toggle" type="button" aria-label="<?= $bn ? 'মেনু খুলুন' : 'Open menu' ?>" aria-expanded="false">☰</button>
<nav class="main-nav" aria-label="<?= $bn ? 'প্রধান নেভিগেশন' : 'Main navigation' ?>">
<?php foreach ($headerMenu as $item): ?><a<?= (int)($item['is_cta'] ?? 0) === 1 ? ' class="nav-cta"' : '' ?> href="<?= founder_e((string)$item['href']) ?>"><?= founder_e((string)($bn ? $item['label_bn'] : $item['label_en'])) ?></a><?php endforeach; ?>
<a href="?lang=<?= $bn ? 'en' : 'bn' ?>"><?= $bn ? 'English' : 'বাংলা' ?></a>
</nav></div></header>
<main id="main-content">
<section class="founder-hero"><div class="container founder-hero-grid">
<div><span class="founder-kicker"><?= $bn ? 'প্রতিষ্ঠাতা পরিচিতি' : 'Founder profile' ?></span>
<h1><?= $bn ? 'অনিক আহমেদ মানিক' : 'Anik Ahmed Manik' ?></h1>
<p><?= $bn ? 'প্রতিষ্ঠাতা, মাদকমুক্ত ফাউন্ডেশন' : 'Founder, Madokmukto Foundation' ?></p>
<p><?= $bn ? 'একটি সচেতন, মানবিক ও মাদকমুক্ত সমাজ গঠনের প্রত্যয়ে স্বেচ্ছাসেবী সামাজিক উদ্যোগের সঙ্গে যুক্ত।' : 'Committed to voluntary community initiatives that encourage an aware, compassionate and drug-free society.' ?></p></div>
<div class="founder-mark" aria-label="<?= $bn ? 'অনিক আহমেদ মানিক নামের আদ্যক্ষর' : 'Founder initials' ?>">অ·মা</div>
</div></section>
<section class="founder-content"><div class="container">
<div class="founder-grid">
<article class="founder-card"><h2><?= $bn ? 'পরিচিতি' : 'About the founder' ?></h2>
<p><?= $bn ? 'অনিক আহমেদ মানিক মাদকমুক্ত ফাউন্ডেশনের প্রতিষ্ঠাতা হিসেবে সংগঠনটির সামাজিক উন্নয়নমূলক লক্ষ্য ও স্বেচ্ছাসেবী কার্যক্রমের সঙ্গে যুক্ত। ফাউন্ডেশনটি ২০১৫ সালে প্রতিষ্ঠিত হয়।' : 'Anik Ahmed Manik is the founder of Madokmukto Foundation and is associated with its community development mission and voluntary initiatives. The foundation was established in 2015.' ?></p>
<p><?= $bn ? 'তরুণদের ইতিবাচক কাজে সম্পৃক্ত করা, মাদক ও জুয়া প্রতিরোধে সচেতনতা বৃদ্ধি, শিক্ষা ও তথ্যপ্রযুক্তি জ্ঞান ছড়িয়ে দেওয়া এবং সুবিধাবঞ্চিত মানুষের পাশে দাঁড়ানো—ফাউন্ডেশনের কাজের গুরুত্বপূর্ণ ক্ষেত্র।' : 'The foundation focuses on positive youth engagement, awareness to help prevent drug abuse and gambling, education and digital literacy, and support for disadvantaged people.' ?></p></article>
<aside class="founder-card"><h2><?= $bn ? 'প্রতিষ্ঠাতা ও সংগঠনের তথ্য' : 'Founder and organization' ?></h2>
<div class="founder-facts"><div class="founder-fact"><strong><?= $bn ? 'নাম' : 'Name' ?>:</strong> <?= $bn ? 'অনিক আহমেদ মানিক' : 'Anik Ahmed Manik' ?></div>
<div class="founder-fact"><strong><?= $bn ? 'পদবি' : 'Role' ?>:</strong> <?= $bn ? 'প্রতিষ্ঠাতা' : 'Founder' ?></div>
<div class="founder-fact"><strong><?= $bn ? 'সংগঠন' : 'Organization' ?>:</strong> <?= founder_e($settings['site_name_bn']) ?></div>
<div class="founder-fact"><strong><?= $bn ? 'প্রতিষ্ঠাকাল' : 'Established' ?>:</strong> <?= founder_e($settings['established_year']) ?></div>
<div class="founder-fact"><strong><?= $bn ? 'কার্যালয়' : 'Office' ?>:</strong> <?= founder_e($settings['address_bn']) ?></div></div></aside>
</div>
<div class="founder-cta"><div><strong><?= $bn ? 'সামাজিক উদ্যোগে যুক্ত হোন' : 'Be part of positive change' ?></strong><div><?= $bn ? 'ফাউন্ডেশনের কার্যক্রম ও অংশগ্রহণের উপায় জানুন।' : 'Explore the foundation’s work and ways to participate.' ?></div></div><a href="contact.php"><?= $bn ? 'যোগাযোগ করুন' : 'Contact us' ?> ↗</a></div>
</div></section>
</main>
<footer class="site-footer"><div class="container footer-main"><div class="footer-about"><a class="footer-brand" href="/"><?= founder_e($settings['site_name_bn']) ?></a><p><?= $bn ? 'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন।' : 'A non-political, voluntary and social development organization.' ?></p></div><div class="footer-nav"><strong><?= $bn ? 'দ্রুত লিংক' : 'Quick links' ?></strong><?php foreach ($footerMenu as $item): ?><a href="<?= founder_e((string)$item['href']) ?>"><?= founder_e((string)($bn ? $item['label_bn'] : $item['label_en'])) ?></a><?php endforeach; ?><a href="founder.php"><?= $bn ? 'প্রতিষ্ঠাতা পরিচিতি' : 'Founder profile' ?></a></div><div class="footer-contact"><strong><?= $bn ? 'যোগাযোগ' : 'Contact' ?></strong><span><?= founder_e($settings['address_bn']) ?></span><a href="contact.php"><?= $bn ? 'যোগাযোগ ফর্ম' : 'Contact form' ?></a></div></div><div class="container footer-bottom"><p>© <?= date('Y') ?> <?= founder_e($settings['site_name_bn']) ?>।</p><a href="#main-content"><?= $bn ? 'উপরে ফিরে যান ↑' : 'Back to top ↑' ?></a></div></footer>
<script src="assets/js/main.js"></script>
</body></html>
