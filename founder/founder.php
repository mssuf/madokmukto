<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/site_settings.php';
require_once dirname(__DIR__) . '/includes/site_menu.php';

$settings = madokmukto_public_site_settings();
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang'];
}
$lang = isset($_SESSION['site_lang']) && in_array($_SESSION['site_lang'], ['bn', 'en'], true)
    ? $_SESSION['site_lang'] : $settings['default_language'];
if (!in_array($lang, ['bn', 'en'], true)) {
    $lang = 'bn';
}
function founder_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
$bn = $lang === 'bn';
$headerMenu = madokmukto_site_menu_items('header');
$footerMenu = madokmukto_site_menu_items('footer');
$canonical = 'https://madokmuktofoundation.com/founder/founder.php';
$title = $bn ? 'প্রতিষ্ঠাতা | অনিক আহমেদ মানিক | মাদকমুক্ত ফাউন্ডেশন' : 'Founder | Anik Ahmed Manik | Madokmukto Foundation';
$description = $bn
    ? 'মাদকমুক্ত ফাউন্ডেশনের প্রতিষ্ঠাতা অনিক আহমেদ মানিক এবং ২০১৫ সাল থেকে এগিয়ে চলা সংগঠনের সামাজিক লক্ষ্য ও অঙ্গীকার সম্পর্কে জানুন।'
    : 'Meet Anik Ahmed Manik, founder of Madokmukto Foundation, and learn about the organization’s community mission and commitments since 2015.';
$siteName = (string) $settings['site_name_bn'];
$established = (string) $settings['established_year'];
$office = (string) $settings['address_bn'];
?>
<!doctype html>
<html lang="<?= founder_e($lang) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?= founder_e($description) ?>">
<meta name="theme-color" content="#092f2a">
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
<link rel="stylesheet" href="/assets/css/style.css?v=20261214-brand2">
<link rel="stylesheet" href="assets/css/ui-modernization.css?v=20261214-homepage-v1">
<link rel="stylesheet" href="assets/css/layout-fix.css?v=20261213-sticky1">
<title><?= founder_e($title) ?></title>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => 'অনিক আহমেদ মানিক',
    'jobTitle' => 'প্রতিষ্ঠাতা',
    'worksFor' => ['@type' => 'NGO', 'name' => $siteName, 'url' => 'https://madokmuktofoundation.com/'],
    'url' => $canonical,
    'description' => $description
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<style>
:root{--fp-ink:#102f2a;--fp-muted:#61736d;--fp-green:#08764d;--fp-lime:#c9ef78;--fp-line:#e2ece6;--fp-paper:#f5f8f4}
.founder-page{color:var(--fp-ink);font-family:'Hind Siliguri',sans-serif}
.founder-page .container{width:min(1160px,calc(100% - 40px));margin-inline:auto}
.fp-hero{position:relative;overflow:hidden;padding:76px 0 82px;background:radial-gradient(ellipse at 85% 15%,rgba(201,239,120,.18),transparent 34%),radial-gradient(ellipse at 8% 90%,rgba(25,156,105,.2),transparent 35%),linear-gradient(125deg,#082d31 0%,#0b4c3c 58%,#08734b 100%);color:#fff}
.fp-hero:after{content:"";position:absolute;width:390px;height:390px;border:1px solid rgba(255,255,255,.12);border-radius:50%;right:-130px;bottom:-245px;box-shadow:0 0 0 42px rgba(255,255,255,.025),0 0 0 84px rgba(255,255,255,.02)}
.fp-hero-grid{position:relative;z-index:1;display:grid;grid-template-columns:minmax(0,1.35fr) minmax(250px,.65fr);gap:54px;align-items:center}
.fp-eyebrow{display:inline-flex;align-items:center;gap:10px;padding:8px 14px;border:1px solid rgba(255,255,255,.25);border-radius:30px;color:#e4f7d0;font-size:.94rem;font-weight:600;letter-spacing:.02em}
.fp-eyebrow:before{content:"";width:8px;height:8px;border-radius:50%;background:var(--fp-lime);box-shadow:0 0 0 5px rgba(201,239,120,.13)}
.fp-hero h1{margin:20px 0 7px;color:#fff;font-size:clamp(2.45rem,6vw,4.65rem);line-height:1.13;font-weight:700;letter-spacing:-.035em}
.fp-role{font-size:1.15rem;color:#d7f1df;font-weight:600;margin:0 0 20px}
.fp-lead{max-width:690px;color:rgba(255,255,255,.86);font-size:1.12rem;line-height:1.95;margin:0}
.fp-tags{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px}
.fp-tag{padding:8px 13px;border-radius:8px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);font-size:.9rem;color:#f1f8f2}
.fp-emblem{width:min(100%,290px);aspect-ratio:1;margin:auto;display:grid;place-items:center;position:relative;border-radius:42% 58% 52% 48%/48% 42% 58% 52%;background:linear-gradient(145deg,rgba(255,255,255,.18),rgba(255,255,255,.045));border:1px solid rgba(255,255,255,.3);box-shadow:0 28px 80px rgba(0,0,0,.2),inset 0 0 40px rgba(255,255,255,.06)}
.fp-emblem:before,.fp-emblem:after{content:"";position:absolute;inset:17px;border:1px solid rgba(201,239,120,.42);border-radius:inherit;transform:rotate(24deg)}
.fp-emblem:after{inset:34px;transform:rotate(-22deg);border-color:rgba(255,255,255,.2)}
.fp-monogram{position:relative;z-index:1;text-align:center;color:#fff;font-size:3.7rem;font-weight:700;line-height:1.15}
.fp-monogram small{display:block;margin-top:12px;font:700 .7rem Manrope,sans-serif;letter-spacing:.25em;color:#d6efb5}
.fp-intro{padding:76px 0 30px}
.fp-section-kicker{color:var(--fp-green);font-size:.88rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase}
.fp-section-title{font-size:clamp(1.8rem,3.5vw,2.65rem);line-height:1.3;margin:8px 0 16px;color:var(--fp-ink);font-weight:700}
.fp-intro-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:48px;align-items:start}
.fp-copy{font-size:1.08rem;line-height:2;color:#536760}
.fp-copy p{margin:0 0 15px}
.fp-quote{margin:10px 0 0;padding:27px 28px;border-left:4px solid #8fc94b;border-radius:0 18px 18px 0;background:#eef6e9;color:#244b39;font-size:1.18rem;line-height:1.85;font-weight:600}
.fp-quote small{display:block;margin-top:12px;color:#64806d;font-size:.86rem;font-weight:500}
.fp-values{padding:50px 0 78px;background:var(--fp-paper)}
.fp-section-head{text-align:center;max-width:720px;margin:0 auto 34px}
.fp-section-head p{color:var(--fp-muted);font-size:1.03rem;line-height:1.8;margin:0}
.fp-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.fp-card{padding:27px 25px;border:1px solid var(--fp-line);border-radius:18px;background:#fff;box-shadow:0 12px 34px rgba(20,57,41,.045)}
.fp-card-icon{width:45px;height:45px;display:grid;place-items:center;border-radius:13px;background:#eaf5e9;color:#08764d;font-size:1.35rem;font-weight:700}
.fp-card h3{font-size:1.18rem;margin:17px 0 8px;color:var(--fp-ink)}
.fp-card p{margin:0;color:var(--fp-muted);line-height:1.8}
.fp-journey{padding:76px 0}
.fp-journey-panel{display:grid;grid-template-columns:.72fr 1.28fr;gap:42px;align-items:center;padding:38px;border-radius:24px;background:linear-gradient(125deg,#0a3934,#0d6146);color:#fff}
.fp-year{font:800 clamp(3.5rem,8vw,6rem) Manrope,sans-serif;letter-spacing:-.07em;color:var(--fp-lime);line-height:1}
.fp-year-label{margin-top:12px;color:#d5e9dc;font-weight:600}
.fp-journey-panel h2{color:#fff;font-size:1.7rem;margin:0 0 12px}
.fp-journey-panel p{color:rgba(255,255,255,.82);line-height:1.95;margin:0}
.fp-facts{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
.fp-fact{padding:8px 12px;border:1px solid rgba(255,255,255,.2);border-radius:8px;color:#eff8f0;font-size:.9rem}
.fp-cta{padding:0 0 76px}
.fp-cta-inner{display:flex;align-items:center;justify-content:space-between;gap:24px;padding:30px 34px;border:1px solid var(--fp-line);border-radius:20px;background:#fff}
.fp-cta h2{font-size:1.45rem;margin:0 0 5px;color:var(--fp-ink)}
.fp-cta p{margin:0;color:var(--fp-muted)}
.fp-button{display:inline-flex;align-items:center;gap:10px;padding:13px 21px;border-radius:999px;background:#08764d;color:#fff!important;text-decoration:none;font-weight:700;white-space:nowrap;transition:transform .2s,background .2s}
.fp-button:hover{background:#075e3e;transform:translateY(-2px)}
@media(max-width:800px){.fp-hero{padding:56px 0 62px}.fp-hero-grid,.fp-intro-grid,.fp-journey-panel{grid-template-columns:1fr}.fp-emblem{width:190px;grid-row:1}.fp-cards{grid-template-columns:1fr 1fr}.fp-journey-panel{padding:28px;gap:24px}}
@media(max-width:560px){.founder-page .container{width:min(100% - 30px,1160px)}.fp-hero h1{font-size:2.55rem}.fp-intro{padding:52px 0 24px}.fp-values,.fp-journey{padding:52px 0}.fp-cards{grid-template-columns:1fr}.fp-cta-inner{align-items:flex-start;flex-direction:column;padding:24px}.fp-cta{padding-bottom:52px}.fp-quote{padding:21px}.fp-emblem{width:155px}.fp-monogram{font-size:3rem}}
</style>
</head>
<body class="founder-page">
<a class="skip-link" href="#main-content"><?= $bn ? 'মূল কনটেন্টে যান' : 'Skip to content' ?></a>
<div class="utility-bar"><div class="container utility-inner"><span><?= founder_e($office) ?></span><span><?= $bn ? 'অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন' : 'Non-political · Volunteer-led · Social development' ?></span></div></div>
<header class="site-header"><div class="container nav-wrap">
<a class="brand" href="/"><span class="brand-mark"><img src="/assets/images/foundation-mark.svg?v=20261214-brand2" width="49" height="49" alt=""></span><span class="brand-name"><?= founder_e($siteName) ?> <small>FOUNDATION · EST. <?= founder_e($established) ?></small></span></a>
<button class="menu-toggle" type="button" aria-label="<?= $bn ? 'মেনু খুলুন' : 'Open menu' ?>" aria-expanded="false">☰</button>
<nav class="main-nav" aria-label="<?= $bn ? 'প্রধান নেভিগেশন' : 'Main navigation' ?>">
<?php foreach ($headerMenu as $item): ?><a<?= (int)($item['is_cta'] ?? 0) === 1 ? ' class="nav-cta"' : '' ?> href="<?= founder_e(preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/', (string)$item['href']) ? '/' . (string)$item['href'] : '/' . ltrim((string)$item['href'], '/')) ?>"><?= founder_e((string)($bn ? $item['label_bn'] : $item['label_en'])) ?></a><?php endforeach; ?>
<a href="?lang=<?= $bn ? 'en' : 'bn' ?>"><?= $bn ? 'English' : 'বাংলা' ?></a>
</nav></div></header>
<main id="main-content">
<section class="fp-hero"><div class="container fp-hero-grid">
<div><span class="fp-eyebrow"><?= $bn ? 'প্রতিষ্ঠাতা পরিচিতি' : 'FOUNDER PROFILE' ?></span>
<h1><?= $bn ? 'অনিক আহমেদ মানিক' : 'Anik Ahmed Manik' ?></h1>
<p class="fp-role"><?= $bn ? 'প্রতিষ্ঠাতা · মাদকমুক্ত ফাউন্ডেশন' : 'Founder · Madokmukto Foundation' ?></p>
<p class="fp-lead"><?= $bn ? 'সুস্থ সমাজ, মাদকমুক্ত আগামী—এই অঙ্গীকারকে সামনে রেখে মানুষের সচেতনতা, ইতিবাচক সামাজিক অংশগ্রহণ এবং স্বেচ্ছাসেবী উদ্যোগকে এগিয়ে নেওয়ার প্রত্যয়ে প্রতিষ্ঠিত একটি সংগঠনের পরিচয়।' : 'A community initiative founded around a clear commitment: a healthy society and a drug-free tomorrow, advanced through awareness, positive participation and voluntary action.' ?></p>
<div class="fp-tags"><span class="fp-tag"><?= $bn ? 'সামাজিক উন্নয়ন' : 'Social development' ?></span><span class="fp-tag"><?= $bn ? 'যুবসমাজের ইতিবাচক অংশগ্রহণ' : 'Positive youth engagement' ?></span><span class="fp-tag"><?= $bn ? 'স্বেচ্ছাসেবী উদ্যোগ' : 'Volunteer initiatives' ?></span></div></div>
<div class="fp-emblem" role="img" aria-label="<?= $bn ? 'অনিক আহমেদ মানিকের নামের আদ্যক্ষর' : 'Founder initials' ?>"><div class="fp-monogram">অ·মা<small>FOUNDER</small></div></div>
</div></section>
<section class="fp-intro"><div class="container fp-intro-grid">
<div><span class="fp-section-kicker"><?= $bn ? 'ব্যক্তি ও অঙ্গীকার' : 'PROFILE & PURPOSE' ?></span>
<h2 class="fp-section-title"><?= $bn ? 'পরিবর্তনের শুরু সচেতনতা ও সম্মিলিত উদ্যোগে' : 'Change begins with awareness and collective action' ?></h2>
<div class="fp-copy">
<p><?= $bn ? 'অনিক আহমেদ মানিক মাদকমুক্ত ফাউন্ডেশনের প্রতিষ্ঠাতা। তাঁর প্রতিষ্ঠিত সংগঠনটি একটি অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক উদ্যোগ হিসেবে কাজ করে।' : 'Anik Ahmed Manik is the founder of Madokmukto Foundation, a non-political, volunteer-led initiative focused on social development.' ?></p>
<p><?= $bn ? 'ফাউন্ডেশনের লক্ষ্য হলো সমাজের মানুষের মধ্যে সচেতনতা বৃদ্ধি, তরুণদের গঠনমূলক কাজে সম্পৃক্ত করা এবং স্থানীয় পর্যায়ে সহযোগিতা ও মানবিক উদ্যোগকে উৎসাহিত করা।' : 'The foundation aims to strengthen public awareness, encourage constructive youth participation, and support cooperation and community-minded initiatives at the local level.' ?></p>
<p><?= $bn ? 'এই পরিচিতি পৃষ্ঠায় প্রতিষ্ঠাতা ও সংগঠনের প্রকাশযোগ্য তথ্য তুলে ধরা হয়েছে। ব্যক্তিগত জীবনের অনপ্রকাশিত বা যাচাই-না-করা তথ্য এখানে সংযোজন করা হয়নি।' : 'This page presents verified, publishable information about the founder and the organization; unverified personal details have intentionally been left out.' ?></p>
</div></div>
<blockquote class="fp-quote"><?= $bn ? '“সুস্থ সমাজ, মাদকমুক্ত আগামী”—সচেতনতা, দায়িত্বশীলতা ও সম্মিলিত সামাজিক উদ্যোগের একটি অঙ্গীকার।' : '“A healthy society, a drug-free tomorrow”—a commitment to awareness, responsibility and collective community action.' ?><small><?= founder_e($siteName) ?></small></blockquote>
</div></section>
<section class="fp-values"><div class="container">
<div class="fp-section-head"><span class="fp-section-kicker"><?= $bn ? 'কাজের অগ্রাধিকার' : 'AREAS OF COMMITMENT' ?></span>
<h2 class="fp-section-title"><?= $bn ? 'যে লক্ষ্যগুলোকে সামনে রেখে পথচলা' : 'The mission in action' ?></h2>
<p><?= $bn ? 'ফাউন্ডেশনের সামাজিক উদ্যোগের মূল ক্ষেত্রগুলো—' : 'The foundation’s community initiatives focus on these key areas.' ?></p></div>
<div class="fp-cards">
<article class="fp-card"><div class="fp-card-icon">01</div><h3><?= $bn ? 'সচেতনতা ও প্রতিরোধ' : 'Awareness & prevention' ?></h3><p><?= $bn ? 'মাদক, জুয়া ও ক্ষতিকর সামাজিক প্রবণতা সম্পর্কে সচেতনতা তৈরি এবং প্রতিরোধমূলক সামাজিক উদ্যোগে উৎসাহ।' : 'Building awareness about drugs, gambling and harmful social trends while encouraging preventive community action.' ?></p></article>
<article class="fp-card"><div class="fp-card-icon">02</div><h3><?= $bn ? 'শিক্ষা ও দক্ষতা' : 'Education & skills' ?></h3><p><?= $bn ? 'শিক্ষা, তথ্যপ্রযুক্তি জ্ঞান ও ডিজিটাল দক্ষতা অর্জনে আগ্রহ তৈরি এবং শেখার সুযোগ প্রসারে উদ্যোগ।' : 'Encouraging education, information technology knowledge and digital skills, and supporting access to learning.' ?></p></article>
<article class="fp-card"><div class="fp-card-icon">03</div><h3><?= $bn ? 'মানবিক সহায়তা' : 'Community support' ?></h3><p><?= $bn ? 'সুবিধাবঞ্চিত ও ঝরে পড়া শিক্ষার্থীদের পাশে দাঁড়ানো এবং স্থানীয় পর্যায়ে সহযোগিতামূলক উদ্যোগকে এগিয়ে নেওয়া।' : 'Supporting disadvantaged and out-of-school learners and advancing practical cooperation at the community level.' ?></p></article>
</div></div></section>
<section class="fp-journey"><div class="container"><div class="fp-journey-panel">
<div><div class="fp-year"><?= founder_e($established) ?></div><div class="fp-year-label"><?= $bn ? 'প্রতিষ্ঠার বছর' : 'YEAR ESTABLISHED' ?></div></div>
<div><h2><?= $bn ? 'একটি সামাজিক অঙ্গীকারের যাত্রা' : 'The beginning of a community commitment' ?></h2>
<p><?= $bn ? 'মাদকমুক্ত ফাউন্ডেশন প্রতিষ্ঠিত হয় ২০১৫ সালে। প্রতিষ্ঠালগ্ন থেকে সংগঠনটির পরিচয়—অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক উদ্যোগ। এর মূল প্রেরণা একটি সচেতন, মানবিক ও মাদকমুক্ত সমাজ গঠনে মানুষের অংশগ্রহণ বাড়ানো।' : 'Madokmukto Foundation was established in 2015 as a non-political, volunteer-led social development initiative. Its purpose is to encourage wider community participation in building an aware, compassionate and drug-free society.' ?></p>
<div class="fp-facts"><span class="fp-fact"><?= $bn ? 'অরাজনৈতিক' : 'Non-political' ?></span><span class="fp-fact"><?= $bn ? 'স্বেচ্ছাসেবী' : 'Volunteer-led' ?></span><span class="fp-fact"><?= $bn ? 'সামাজিক উন্নয়ন' : 'Social development' ?></span></div>
</div></div></div></section>
<section class="fp-cta"><div class="container"><div class="fp-cta-inner">
<div><h2><?= $bn ? 'সামাজিক উদ্যোগে অংশ নিন' : 'Be part of positive change' ?></h2><p><?= $bn ? 'ফাউন্ডেশনের কার্যক্রম, সহযোগিতা ও যোগাযোগের তথ্য জানুন।' : 'Learn about the foundation’s initiatives, ways to contribute and contact details.' ?></p></div>
<a class="fp-button" href="/contact.php"><?= $bn ? 'যোগাযোগ করুন' : 'Contact the foundation' ?> <span aria-hidden="true">↗</span></a>
</div></div></section>
</main>
<footer class="site-footer"><div class="container footer-main"><div class="footer-about"><a class="footer-brand" href="/"><?= founder_e($siteName) ?></a><p><?= $bn ? 'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন।' : 'A non-political, voluntary and social development organization.' ?></p></div><div class="footer-nav"><strong><?= $bn ? 'দ্রুত লিংক' : 'Quick links' ?></strong><?php foreach ($footerMenu as $item): ?><a href="<?= founder_e((string)$item['href']) ?>"><?= founder_e((string)($bn ? $item['label_bn'] : $item['label_en'])) ?></a><?php endforeach; ?><a href="/founder/founder.php"><?= $bn ? 'প্রতিষ্ঠাতা পরিচিতি' : 'Founder profile' ?></a></div><div class="footer-contact"><strong><?= $bn ? 'যোগাযোগ' : 'Contact' ?></strong><span><?= founder_e($office) ?></span><a href="contact.php"><?= $bn ? 'যোগাযোগ ফর্ম' : 'Contact form' ?></a></div></div><div class="container footer-bottom"><p>© <?= date('Y') ?> <?= founder_e($siteName) ?>।</p><a href="#main-content"><?= $bn ? 'উপরে ফিরে যান ↑' : 'Back to top ↑' ?></a></div></footer>
<script src="/assets/js/main.js"></script>
</body></html>
