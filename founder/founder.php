<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/site_settings.php';
require_once __DIR__ . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/facebook-page-embed.php';
$founderProfile = require __DIR__ . '/includes/profile-data.php';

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
// Founder-page navigation is intentionally independent from the homepage menu.
$founderNavigation = [
    ['label_bn' => 'প্রতিষ্ঠাতা', 'label_en' => 'Founder', 'href' => '#founder-home', 'is_cta' => 0],
    ['label_bn' => 'পরিচিতি', 'label_en' => 'Profile', 'href' => '#founder-profile', 'is_cta' => 0],
    ['label_bn' => 'লক্ষ্য ও অঙ্গীকার', 'label_en' => 'Mission', 'href' => '#founder-mission', 'is_cta' => 0],
    ['label_bn' => 'যাত্রা', 'label_en' => 'Journey', 'href' => '#founder-journey', 'is_cta' => 0],
    ['label_bn' => 'যোগাযোগ', 'label_en' => 'Contact', 'href' => '#founder-contact', 'is_cta' => 1],
];
$headerMenu = $founderNavigation;
$footerMenu = $founderNavigation;
$canonical = $founderProfile['profile_url'];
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
<link rel="stylesheet" href="/assets/css/ui-modernization.css?v=20261214-homepage-v1">
<link rel="stylesheet" href="/assets/css/layout-fix.css?v=20261213-sticky1">
<link rel="stylesheet" href="/founder/assets/css/founder.css?v=20261218-1">
<title><?= founder_e($title) ?></title>
<script type="application/ld+json"><?= founder_schema_json($founderProfile, $description, $lang) ?></script>

</head>
<body class="founder-page">
<a class="skip-link" href="#main-content"><?= $bn ? 'মূল কনটেন্টে যান' : 'Skip to content' ?></a>
<div class="utility-bar"><div class="container utility-inner"><span><?= founder_e($office) ?></span><span><?= $bn ? 'অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন' : 'Non-political · Volunteer-led · Social development' ?></span></div></div>
<header class="site-header"><div class="container nav-wrap">
<a class="brand" href="#founder-home"><span class="brand-mark"><img src="/assets/images/foundation-mark.svg?v=20261214-brand2" width="49" height="49" alt=""></span><span class="brand-name"><?= founder_e($siteName) ?> <small>FOUNDATION · EST. <?= founder_e($established) ?></small></span></a>
<button class="menu-toggle" type="button" aria-label="<?= $bn ? 'মেনু খুলুন' : 'Open menu' ?>" aria-expanded="false">☰</button>
<nav class="main-nav" aria-label="<?= $bn ? 'প্রধান নেভিগেশন' : 'Main navigation' ?>">
<?php foreach ($headerMenu as $item): ?><a<?= (int)($item['is_cta'] ?? 0) === 1 ? ' class="nav-cta"' : '' ?> href="<?= founder_e((string)$item['href']) ?>"><?= founder_e((string)($bn ? $item['label_bn'] : $item['label_en'])) ?></a><?php endforeach; ?>
<a href="?lang=<?= $bn ? 'en' : 'bn' ?>"><?= $bn ? 'English' : 'বাংলা' ?></a>
</nav></div></header>
<main id="main-content">
<section class="fp-hero" id="founder-home"><div class="container fp-hero-grid">
<div><span class="fp-eyebrow"><?= $bn ? 'প্রতিষ্ঠাতা পরিচিতি' : 'FOUNDER PROFILE' ?></span>
<h1><?= $bn ? 'অনিক আহমেদ মানিক' : 'Anik Ahmed Manik' ?></h1>
<p class="fp-role"><?= $bn ? 'প্রতিষ্ঠাতা · মাদকমুক্ত ফাউন্ডেশন' : 'Founder · Madokmukto Foundation' ?></p>
<p class="fp-lead"><?= $bn ? 'সুস্থ সমাজ, মাদকমুক্ত আগামী—এই অঙ্গীকারকে সামনে রেখে মানুষের সচেতনতা, ইতিবাচক সামাজিক অংশগ্রহণ এবং স্বেচ্ছাসেবী উদ্যোগকে এগিয়ে নেওয়ার প্রত্যয়ে প্রতিষ্ঠিত একটি সংগঠনের পরিচয়।' : 'A community initiative founded around a clear commitment: a healthy society and a drug-free tomorrow, advanced through awareness, positive participation and voluntary action.' ?></p>
<div class="fp-tags"><span class="fp-tag"><?= $bn ? 'সামাজিক উন্নয়ন' : 'Social development' ?></span><span class="fp-tag"><?= $bn ? 'যুবসমাজের ইতিবাচক অংশগ্রহণ' : 'Positive youth engagement' ?></span><span class="fp-tag"><?= $bn ? 'স্বেচ্ছাসেবী উদ্যোগ' : 'Volunteer initiatives' ?></span></div></div>
<div class="fp-emblem" role="img" aria-label="<?= $bn ? 'অনিক আহমেদ মানিকের নামের আদ্যক্ষর' : 'Founder initials' ?>"><div class="fp-monogram">অ·মা<small>FOUNDER</small></div></div>
</div></section>
<section class="fp-intro" id="founder-profile"><div class="container fp-intro-grid">
<div><span class="fp-section-kicker"><?= $bn ? 'ব্যক্তি ও অঙ্গীকার' : 'PROFILE & PURPOSE' ?></span>
<h2 class="fp-section-title"><?= $bn ? 'পরিবর্তনের শুরু সচেতনতা ও সম্মিলিত উদ্যোগে' : 'Change begins with awareness and collective action' ?></h2>
<div class="fp-copy">
<p><?= $bn ? 'অনিক আহমেদ মানিক মাদকমুক্ত ফাউন্ডেশনের প্রতিষ্ঠাতা। তাঁর প্রতিষ্ঠিত সংগঠনটি একটি অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক উদ্যোগ হিসেবে কাজ করে।' : 'Anik Ahmed Manik is the founder of Madokmukto Foundation, a non-political, volunteer-led initiative focused on social development.' ?></p>
<p><?= $bn ? 'ফাউন্ডেশনের লক্ষ্য হলো সমাজের মানুষের মধ্যে সচেতনতা বৃদ্ধি, তরুণদের গঠনমূলক কাজে সম্পৃক্ত করা এবং স্থানীয় পর্যায়ে সহযোগিতা ও মানবিক উদ্যোগকে উৎসাহিত করা।' : 'The foundation aims to strengthen public awareness, encourage constructive youth participation, and support cooperation and community-minded initiatives at the local level.' ?></p>
<p><?= $bn ? 'এই পরিচিতি পৃষ্ঠায় প্রতিষ্ঠাতা ও সংগঠনের প্রকাশযোগ্য তথ্য তুলে ধরা হয়েছে। ব্যক্তিগত জীবনের অনপ্রকাশিত বা যাচাই-না-করা তথ্য এখানে সংযোজন করা হয়নি।' : 'This page presents verified, publishable information about the founder and the organization; unverified personal details have intentionally been left out.' ?></p>
</div></div>
<blockquote class="fp-quote"><?= $bn ? '“সুস্থ সমাজ, মাদকমুক্ত আগামী”—সচেতনতা, দায়িত্বশীলতা ও সম্মিলিত সামাজিক উদ্যোগের একটি অঙ্গীকার।' : '“A healthy society, a drug-free tomorrow”—a commitment to awareness, responsibility and collective community action.' ?><small><?= founder_e($siteName) ?></small></blockquote>
</div></section>
<section class="fp-values" id="founder-mission"><div class="container">
<div class="fp-section-head"><span class="fp-section-kicker"><?= $bn ? 'কাজের অগ্রাধিকার' : 'AREAS OF COMMITMENT' ?></span>
<h2 class="fp-section-title"><?= $bn ? 'যে লক্ষ্যগুলোকে সামনে রেখে পথচলা' : 'The mission in action' ?></h2>
<p><?= $bn ? 'ফাউন্ডেশনের সামাজিক উদ্যোগের মূল ক্ষেত্রগুলো—' : 'The foundation’s community initiatives focus on these key areas.' ?></p></div>
<div class="fp-cards">
<article class="fp-card"><div class="fp-card-icon">01</div><h3><?= $bn ? 'সচেতনতা ও প্রতিরোধ' : 'Awareness & prevention' ?></h3><p><?= $bn ? 'মাদক, জুয়া ও ক্ষতিকর সামাজিক প্রবণতা সম্পর্কে সচেতনতা তৈরি এবং প্রতিরোধমূলক সামাজিক উদ্যোগে উৎসাহ।' : 'Building awareness about drugs, gambling and harmful social trends while encouraging preventive community action.' ?></p></article>
<article class="fp-card"><div class="fp-card-icon">02</div><h3><?= $bn ? 'শিক্ষা ও দক্ষতা' : 'Education & skills' ?></h3><p><?= $bn ? 'শিক্ষা, তথ্যপ্রযুক্তি জ্ঞান ও ডিজিটাল দক্ষতা অর্জনে আগ্রহ তৈরি এবং শেখার সুযোগ প্রসারে উদ্যোগ।' : 'Encouraging education, information technology knowledge and digital skills, and supporting access to learning.' ?></p></article>
<article class="fp-card"><div class="fp-card-icon">03</div><h3><?= $bn ? 'মানবিক সহায়তা' : 'Community support' ?></h3><p><?= $bn ? 'সুবিধাবঞ্চিত ও ঝরে পড়া শিক্ষার্থীদের পাশে দাঁড়ানো এবং স্থানীয় পর্যায়ে সহযোগিতামূলক উদ্যোগকে এগিয়ে নেওয়া।' : 'Supporting disadvantaged and out-of-school learners and advancing practical cooperation at the community level.' ?></p></article>
</div></div></section>
<section class="fp-journey" id="founder-journey"><div class="container"><div class="fp-journey-panel">
<div><div class="fp-year"><?= founder_e($established) ?></div><div class="fp-year-label"><?= $bn ? 'প্রতিষ্ঠার বছর' : 'YEAR ESTABLISHED' ?></div></div>
<div><h2><?= $bn ? 'একটি সামাজিক অঙ্গীকারের যাত্রা' : 'The beginning of a community commitment' ?></h2>
<p><?= $bn ? 'মাদকমুক্ত ফাউন্ডেশন প্রতিষ্ঠিত হয় ২০১৫ সালে। প্রতিষ্ঠালগ্ন থেকে সংগঠনটির পরিচয়—অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক উদ্যোগ। এর মূল প্রেরণা একটি সচেতন, মানবিক ও মাদকমুক্ত সমাজ গঠনে মানুষের অংশগ্রহণ বাড়ানো।' : 'Madokmukto Foundation was established in 2015 as a non-political, volunteer-led social development initiative. Its purpose is to encourage wider community participation in building an aware, compassionate and drug-free society.' ?></p>
<div class="fp-facts"><span class="fp-fact"><?= $bn ? 'অরাজনৈতিক' : 'Non-political' ?></span><span class="fp-fact"><?= $bn ? 'স্বেচ্ছাসেবী' : 'Volunteer-led' ?></span><span class="fp-fact"><?= $bn ? 'সামাজিক উন্নয়ন' : 'Social development' ?></span></div>
</div></div></div></section>
<section class="fp-cta" id="founder-contact"><div class="container"><div class="fp-cta-inner">
<div><h2><?= $bn ? 'সামাজিক উদ্যোগে অংশ নিন' : 'Be part of positive change' ?></h2><p><?= $bn ? 'ফাউন্ডেশনের কার্যক্রম, সহযোগিতা ও যোগাযোগের তথ্য জানুন।' : 'Learn about the foundation’s initiatives, ways to contribute and contact details.' ?></p></div>
<a class="fp-button" href="/contact.php"><?= $bn ? 'যোগাযোগ করুন' : 'Contact the foundation' ?> <span aria-hidden="true">↗</span></a>
</div></div></section>
<?php madokmukto_render_facebook_page_embed($bn); ?>
</main>
<!-- Public footer template: preserve the established Foundation footer layout. -->
<footer class="site-footer"><div class="container footer-main"><div class="footer-about"><a class="footer-brand" href="#founder-home"><?= founder_e($siteName) ?></a><p><?= $bn ? 'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন।' : 'A non-political, voluntary and social development organization.' ?></p></div><div class="footer-nav"><strong><?= $bn ? 'দ্রুত লিংক' : 'Quick links' ?></strong><?php foreach ($footerMenu as $item): ?><a href="<?= founder_e((string)$item['href']) ?>"><?= founder_e((string)($bn ? $item['label_bn'] : $item['label_en'])) ?></a><?php endforeach; ?></div><div class="footer-contact"><strong><?= $bn ? 'যোগাযোগ' : 'Contact' ?></strong><span><?= founder_e($office) ?></span><a href="contact.php"><?= $bn ? 'যোগাযোগ ফর্ম' : 'Contact form' ?></a></div></div><div class="container footer-bottom"><p>© <?= date('Y') ?> <?= founder_e($siteName) ?>।</p><a href="#main-content"><?= $bn ? 'উপরে ফিরে যান ↑' : 'Back to top ↑' ?></a></div></footer>
<script src="/assets/js/main.js"></script>
<script src="/founder/assets/js/founder.js?v=20261218-1" defer></script>
</body></html>
