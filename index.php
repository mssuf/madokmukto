<?php
declare(strict_types=1);
// Prevent shared-hosting and proxy caches from serving stale homepage markup.
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
require_once __DIR__ . '/includes/visitor_tracking.php';
require_once __DIR__ . '/includes/site_settings.php';
require_once __DIR__ . '/includes/site_menu.php';
require_once __DIR__ . '/includes/homepage_builder.php';
require_once __DIR__ . '/includes/facebook-page-embed.php';
// Full visual preview is restricted to authenticated Admin users with Builder access.
$homepagePreviewMode = isset($_GET['homepage_preview']);
if ($homepagePreviewMode) {
    require_once __DIR__ . '/includes/admin_auth.php';
    $homepagePreviewUser = admin_require_login();
    admin_require_permission($homepagePreviewUser, 'homepage.content.manage');
    $homepagePreviewId = filter_var($_GET['homepage_preview'], FILTER_VALIDATE_INT);
    if (!$homepagePreviewId || $homepagePreviewId < 1) { http_response_code(404); exit('Preview Revision পাওয়া যায়নি।'); }
    $homepagePreviewStmt = admin_pdo()->prepare("SELECT payload_json FROM homepage_revisions WHERE id = :id AND status IN ('draft','approved','published') LIMIT 1");
    $homepagePreviewStmt->execute(['id' => $homepagePreviewId]);
    $homepagePreviewJson = $homepagePreviewStmt->fetchColumn();
    if (!is_string($homepagePreviewJson) || $homepagePreviewJson === '') { http_response_code(404); exit('Preview Revision পাওয়া যায়নি।'); }
    try { $GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = madokmukto_homepage_validate_payload(json_decode($homepagePreviewJson, true)); }
    catch (Throwable $previewError) { http_response_code(422); exit('Preview Revision-এর তথ্য সঠিক নয়।'); }
}
$siteSettings = madokmukto_public_site_settings();
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang'];
}
$lang = $_SESSION['site_lang'] ?? $siteSettings['default_language'];
if (!in_array($lang, ['bn', 'en'], true)) $lang = 'bn';
$copy = [
 'bn' => [
  'tag'=>'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন',
  'nav_home'=>'হোম','nav_about'=>'আমাদের সম্পর্কে','nav_work'=>'কার্যক্রম','nav_contact'=>'যোগাযোগ',
  'hero_tag'=>'স্থাপিত: ২০১৫','hero_title'=>'মাদকমুক্ত সমাজ গড়ি, <span>সম্ভাবনাময় ভবিষ্যৎ</span> তৈরি করি',
  'hero_text'=>'বাংলাদেশের সব অঞ্চলে স্থানীয় জনগোষ্ঠী, তরুণ ও স্বেচ্ছাসেবকদের সঙ্গে যুক্ত হয়ে মাদক, জুয়া ও অপরাধ প্রতিরোধ, শিক্ষা, দক্ষতা, ক্রীড়া এবং মানবিক উন্নয়নে কাজ করার জাতীয় অঙ্গীকার আমাদের।',
  'learn'=>'আমাদের সম্পর্কে জানুন','activities_btn'=>'আমাদের কার্যক্রম',
  'about_kicker'=>'আমাদের পরিচয়','about_title'=>'একটি সচেতন, মানবিক ও দায়িত্বশীল সমাজের প্রত্যয়ে',
  'about_text'=>'মাদকমুক্ত ফাউন্ডেশন ২০১৫ সালে প্রতিষ্ঠিত একটি অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন। গৌরীপুরে প্রতিষ্ঠালগ্নের অভিজ্ঞতাকে ভিত্তি করে সমগ্র বাংলাদেশে স্থানীয় জনগোষ্ঠী ও স্বেচ্ছাসেবকদের সম্পৃক্ত করে সচেতনতা, শিক্ষা, যুব উন্নয়ন, ক্রীড়া এবং মানবিক কার্যক্রম সম্প্রসারণ আমাদের লক্ষ্য।',
  'mission_title'=>'আমাদের লক্ষ্য','mission_text'=>'বাংলাদেশের প্রতিটি অঞ্চলে তরুণদের মাদক, জুয়া ও অপরাধ থেকে দূরে রেখে ইতিবাচক কাজে সম্পৃক্ত করা; শিক্ষা, প্রযুক্তি ও দক্ষতা উন্নয়নের সুযোগ বাড়ানো; এবং স্থানীয় প্রয়োজন অনুযায়ী টেকসই জনকল্যাণমূলক উদ্যোগ গড়ে তোলা।',
  'work_kicker'=>'আমাদের উদ্যোগ','work_title'=>'যে বিষয়গুলোতে আমরা কাজ করি',
  'w1'=>'সামাজিক সচেতনতা','w1d'=>'মাদক, জুয়া ও অপরাধ প্রতিরোধে সচেতনতামূলক আয়োজন ও কমিউনিটি আলোচনা।',
  'w2'=>'শিক্ষা ও দক্ষতা','w2d'=>'শিক্ষার প্রসার, তথ্যপ্রযুক্তি জ্ঞান এবং ঝরে পড়া শিক্ষার্থীদের সহায়তায় উদ্যোগ।',
  'w3'=>'যুব উন্নয়ন ও ক্রীড়া','w3d'=>'তরুণদের সুস্থ বিনোদন, খেলাধুলা, নেতৃত্ব ও দলগত কাজে উৎসাহিত করা।',
  'w4'=>'মানবিক সহায়তা','w4d'=>'সামর্থ্য অনুযায়ী অসহায় ও সুবিধাবঞ্চিত মানুষের পাশে দাঁড়ানো।',
  'join_title'=>'পরিবর্তন শুরু হোক আমাদের প্রত্যেকের হাত ধরে','join_text'=>'বাংলাদেশের যেকোনো অঞ্চল থেকে স্বেচ্ছাসেবক, শুভানুধ্যায়ী ও অংশীদার হিসেবে যুক্ত হয়ে সচেতনতা ছড়িয়ে দিন, ভালো কাজে অংশ নিন এবং স্থানীয় উদ্যোগকে জাতীয় সামাজিক উন্নয়নের সঙ্গে যুক্ত করুন।',
  'contact_title'=>'যোগাযোগ করুন','address_label'=>'ঠিকানা','address'=>'ভূটিয়ারকোনা বাজার, মাওহা ইউনিয়ন, গৌরীপুর, ময়মনসিংহ, বাংলাদেশ',
  'email_label'=>'ইমেইল','phone_label'=>'ফোন','footer'=>'© '.date('Y').' মাদকমুক্ত ফাউন্ডেশন। সর্বস্বত্ব সংরক্ষিত।',
  'nonprofit'=>'সামাজিক কল্যাণে স্বেচ্ছাসেবী উদ্যোগ'
 ],
 'en' => [
  'tag'=>'A non-political, voluntary and social development organization',
  'nav_home'=>'Home','nav_about'=>'About','nav_work'=>'Our Work','nav_contact'=>'Contact',
  'hero_tag'=>'Established: 2015','hero_title'=>'Building a drug-free society, <span>shaping a brighter future</span>',
  'hero_text'=>'We aim to work with local communities, young people and volunteers across Bangladesh to prevent drug abuse, gambling and crime while advancing education, skills, sports and humanitarian development.',
  'learn'=>'Discover our foundation','activities_btn'=>'Our activities',
  'about_kicker'=>'Who we are','about_title'=>'Working towards an aware, compassionate and responsible society',
  'about_text'=>'Established in 2015, Madokmukto Foundation is a non-political, voluntary and social development organization. Building on our founding experience in Gauripur, we aim to expand community-led awareness, education, youth development, sports and humanitarian initiatives across Bangladesh.',
  'mission_title'=>'Our mission','mission_text'=>'To engage young people across Bangladesh in positive activities, help prevent drug abuse, gambling and crime, expand access to education and digital skills, and support locally driven, sustainable community development.',
  'work_kicker'=>'What we do','work_title'=>'Our areas of focus',
  'w1'=>'Community awareness','w1d'=>'Community conversations and awareness initiatives to help prevent drugs, gambling and crime.',
  'w2'=>'Education & skills','w2d'=>'Supporting education, digital literacy and initiatives for students at risk of dropping out.',
  'w3'=>'Youth & sports','w3d'=>'Encouraging healthy recreation, sports, leadership and teamwork among young people.',
  'w4'=>'Humanitarian support','w4d'=>'Standing beside disadvantaged people through community-led support.',
  'join_title'=>'Positive change begins with each of us','join_text'=>'Join from any part of Bangladesh as a volunteer, supporter or partner—spread awareness, take part in constructive activities and connect local initiatives with national social development.',
  'contact_title'=>'Get in touch','address_label'=>'Address','address'=>'Bhutiyarkona Bazar, Mawha Union, Gauripur, Mymensingh, Bangladesh',
  'email_label'=>'Email','phone_label'=>'Phone','footer'=>'© '.date('Y').' Madokmukto Foundation. All rights reserved.',
  'nonprofit'=>'A voluntary initiative for social good'
 ]
 ];
$copy['bn']['tag'] = $siteSettings['site_tagline_bn'];
$copy['en']['tag'] = $siteSettings['site_tagline_en'];
$copy['bn']['hero_tag'] = 'স্থাপিত: ' . $siteSettings['established_year'];
$copy['en']['hero_tag'] = 'Established: ' . $siteSettings['established_year'];
$copy['bn']['address'] = $siteSettings['address_bn'];
$copy['en']['address'] = $siteSettings['address_en'];
$copy['bn']['footer'] = '© ' . date('Y') . ' ' . $siteSettings['site_name_bn'] . '। সর্বস্বত্ব সংরক্ষিত।';
$copy['en']['footer'] = '© ' . date('Y') . ' ' . $siteSettings['site_name_en'] . '. All rights reserved.';
$copy = madokmukto_homepage_apply_copy($copy);
$t = $copy[$lang];
if ($homepagePreviewMode) { $t['homepage_preview_banner'] = $lang === 'bn' ? 'এটি ব্যক্তিগত Draft Preview — Live Homepage অপরিবর্তিত।' : 'Private draft preview — the live homepage is unchanged.'; }
$headerMenu = madokmukto_site_menu_items('header');
$footerMenu = madokmukto_site_menu_items('footer');
$homeCanonical = $lang === 'en' ? 'https://madokmuktofoundation.com/?lang=en' : 'https://madokmuktofoundation.com/';
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
 <meta charset="utf-8"><meta name="google-site-verification" content="rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <meta name="description" content="<?= e($lang === 'bn' ? $siteSettings['seo_description_bn'] : $siteSettings['seo_description_en']) ?>">
 <meta name="theme-color" content="#103b31">
 <meta name="robots" content="index,follow,max-image-preview:large">
 <meta property="og:type" content="website">
 <meta property="og:site_name" content="<?= e($siteSettings['site_name_en']) ?>">
 <meta property="og:title" content="<?= e($lang === 'bn' ? $siteSettings['seo_title_bn'] : $siteSettings['seo_title_en']) ?>">
 <meta property="og:description" content="<?= e($lang === 'bn' ? $siteSettings['seo_description_bn'] : $siteSettings['seo_description_en']) ?>">
 <meta property="og:url" content="<?= e($homeCanonical) ?>">
 <link rel="canonical" href="<?= e($homeCanonical) ?>">
 <link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2">
 <link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2">
 <link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2">
 <meta name="theme-color" content="#0b6841">
 <link rel="alternate" hreflang="bn-BD" href="https://madokmuktofoundation.com/">
 <link rel="alternate" hreflang="en" href="https://madokmuktofoundation.com/?lang=en">
 <link rel="alternate" hreflang="x-default" href="https://madokmuktofoundation.com/">
 <title><?= e($lang === 'bn' ? $siteSettings['seo_title_bn'] : $siteSettings['seo_title_en']) ?></title>
 <link rel="preconnect" href="https://fonts.googleapis.com">
 <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
 <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
 <link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2">
 <link rel="stylesheet" href="assets/css/ui-modernization.css?v=20261214-homepage-v1">
<link rel="stylesheet" href="assets/css/layout-fix.css?v=20261213-sticky1">
 <link rel="stylesheet" href="assets/css/mobile-homepage-refinement.css?v=20261218-mobile1">
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'NGO', 'name' => $siteSettings['site_name_en'], 'alternateName' => $siteSettings['site_name_bn'], 'url' => 'https://madokmuktofoundation.com/', 'foundingDate' => $siteSettings['established_year'], 'email' => $siteSettings['contact_email'], 'telephone' => $siteSettings['contact_phone'], 'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Bhutiyarkona Bazar, Mawha Union', 'addressLocality' => 'Gauripur', 'addressRegion' => 'Mymensingh', 'addressCountry' => 'BD']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body class="<?= $homepagePreviewMode ? 'homepage-preview-mode' : '' ?>">
<?php if ($homepagePreviewMode): ?><div class="homepage-preview-banner" role="status"><strong><?= e($t['homepage_preview_banner']) ?></strong><a href="/admin/homepage-builder.php">Admin Builder</a><a href="?homepage_preview=<?= (int)$homepagePreviewId ?>&amp;lang=bn">বাংলা</a><a href="?homepage_preview=<?= (int)$homepagePreviewId ?>&amp;lang=en">English</a></div><style>.homepage-preview-banner{position:sticky;top:0;z-index:99999;display:flex;gap:14px;align-items:center;justify-content:center;flex-wrap:wrap;padding:10px 14px;background:#173f32;color:#fff;font:600 14px/1.5 system-ui}.homepage-preview-banner a{color:#fff;text-decoration:underline}.homepage-preview-mode form,.homepage-preview-mode button{pointer-events:none}</style><?php endif; ?>
<a class="skip-link" href="#main-content"><?= e($lang === 'bn' ? 'মূল কনটেন্টে যান' : 'Skip to content') ?></a>
<div class="utility-bar"><div class="container utility-inner"><span><?= e($t['address']) ?></span><span><?= e($lang === 'bn' ? 'অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন' : 'Non-political · Volunteer-led · Social development') ?></span></div></div>
<header class="site-header"><div class="container nav-wrap">
<a class="brand" href="<?= e(madokmukto_homepage_section_href('hero', '/')) ?>" aria-label="Madokmukto Foundation home"><span class="brand-mark"><img src="assets/images/foundation-mark.svg?v=20261214-brand2" width="49" height="49" alt="" aria-hidden="true"></span><span class="brand-name"><?= e($siteSettings['site_name_bn']) ?> <small>FOUNDATION <i>·</i> EST. <?= e($siteSettings['established_year']) ?></small></span></a>
<button class="menu-toggle" type="button" aria-label="<?= e($lang === 'bn' ? 'মেনু খুলুন' : 'Open menu') ?>" aria-expanded="false">☰</button>
<nav class="main-nav" aria-label="Main navigation">
<?php foreach ($headerMenu as $menuItem): ?>
<a<?= (int)($menuItem['is_cta'] ?? 0) === 1 ? ' class="nav-cta"' : '' ?> href="<?= e((string)$menuItem['href']) ?>"><?= e((string)($lang === 'bn' ? $menuItem['label_bn'] : $menuItem['label_en'])) ?><?= (int)($menuItem['is_cta'] ?? 0) === 1 ? ' <span>↗</span>' : '' ?></a>
<?php endforeach; ?>
<a class="lang-switch" href="?lang=<?= $lang === 'bn' ? 'en' : 'bn' ?>"><?= $lang === 'bn' ? 'EN' : 'বাংলা' ?></a>
</nav></div></header>
<main id="main-content">
<?php if (madokmukto_homepage_section_visible('hero')): ?>
<section class="hero" id="home">
 <div class="hero-pattern"></div><div class="container hero-content">
  <span class="eyebrow"><?= e($t['hero_tag']) ?></span><p class="hero-org"><?= e($t['tag']) ?></p>
  <h1><?= $t['hero_title'] ?></h1><p class="hero-copy"><?= e($t['hero_text']) ?></p>
  <div class="hero-actions"><a class="btn btn-primary" href="<?= e(madokmukto_homepage_section_href('about', 'organization.php')) ?>"><?= e($t['learn']) ?> <span>↗</span></a><a class="btn btn-outline" href="<?= e(madokmukto_homepage_section_href('work', 'news.php')) ?>"><?= e($t['activities_btn']) ?></a></div>
  <div class="hero-secondary-actions">
   <a href="join.php"><?= e($lang === 'bn' ? 'স্বেচ্ছাসেবক হিসেবে যুক্ত হোন' : 'Become a volunteer') ?> ↗</a>
   <a href="contact.php"><?= e($lang === 'bn' ? 'এলাকার উদ্যোগের প্রস্তাব দিন' : 'Suggest a community initiative') ?> ↗</a>
  </div>
  <div class="hero-note"><span class="note-dot"></span><?= e($t['nonprofit']) ?></div>
 </div>
 <div class="hero-side" aria-hidden="true">
  <div class="visual-glow"></div>
  <div class="visual-ring ring-a"></div><div class="visual-ring ring-b"></div>
  <div class="visual-core"><span class="core-mark">মু</span><span class="core-caption">MADOKMUKTO<br>FOUNDATION</span></div>
  <div class="visual-chip chip-top"><span class="chip-dot"></span><?= e($lang === 'bn' ? 'যুবসমাজের ইতিবাচক বিকাশ' : 'Positive youth development') ?></div>
  <div class="visual-chip chip-bottom"><span class="chip-dot"></span><?= e($lang === 'bn' ? 'শিক্ষা · ক্রীড়া · সচেতনতা' : 'Education · Sports · Awareness') ?></div>
  <span class="side-label">COMMUNITY · CARE · CHANGE</span>
 </div>
</section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('impact')): ?>
<section class="impact-strip" aria-label="<?= e($lang === 'bn' ? 'ফাউন্ডেশনের পরিচিতি' : 'Foundation at a glance') ?>">
 <div class="container impact-grid">
  <div class="impact-item"><span class="impact-symbol">✦</span><div><strong><?= e($lang === 'bn' ? '২০১৫ সাল থেকে' : 'Since 2015') ?></strong><small><?= e($lang === 'bn' ? 'সামাজিক উন্নয়নে অঙ্গীকার' : 'Committed to social development') ?></small></div></div>
  <div class="impact-item"><span class="impact-symbol">◎</span><div><strong><?= e($lang === 'bn' ? 'অরাজনৈতিক উদ্যোগ' : 'Non-political initiative') ?></strong><small><?= e($lang === 'bn' ? 'স্বেচ্ছাসেবী ও জনকল্যাণমূলক' : 'Volunteer-led for public good') ?></small></div></div>
  <div class="impact-item"><span class="impact-symbol">↗</span><div><strong><?= e($lang === 'bn' ? 'চারটি অগ্রাধিকার ক্ষেত্র' : 'Four focus areas') ?></strong><small><?= e($lang === 'bn' ? 'সচেতনতা · শিক্ষা · ক্রীড়া · সহায়তা' : 'Awareness · Education · Sports · Support') ?></small></div></div>
 </div>
</section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('quick-links')): ?>
<section class="quick-links"><div class="container quick-links-inner">
<?php if (madokmukto_homepage_section_visible('work')): ?><a href="#work"><span>01</span><?= e($lang === 'bn' ? 'আমাদের উদ্যোগ' : 'Our focus areas') ?><b>↗</b></a><?php endif; ?>
<?php if (madokmukto_homepage_section_visible('news')): ?><a href="#news"><span>02</span><?= e($lang === 'bn' ? 'সংবাদ' : 'News') ?><b>↗</b></a><?php endif; ?>
<?php if (madokmukto_homepage_section_visible('activities')): ?><a href="#activities"><span>03</span><?= e($lang === 'bn' ? 'কার্যক্রম' : 'Activities') ?><b>↗</b></a><?php endif; ?>
<?php if (madokmukto_homepage_section_visible('gallery')): ?><a href="#gallery"><span>04</span><?= e($lang === 'bn' ? 'গ্যালারি' : 'Gallery') ?><b>↗</b></a><?php endif; ?>
</div></section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('about')): ?>
<section class="about section" id="about"><div class="container about-grid">
 <div class="section-heading"><span class="kicker"><?= e($t['about_kicker']) ?></span><h2><?= e($t['about_title']) ?></h2><div class="heading-line"></div></div>
 <div class="about-copy"><p><?= e($t['about_text']) ?></p><div class="mission-card"><span class="mission-icon">◎</span><div><h3><?= e($t['mission_title']) ?></h3><p><?= e($t['mission_text']) ?></p></div></div></div>
</div></section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('work')): ?>
<section class="work section" id="work"><div class="container"><div class="section-heading centered"><span class="kicker"><?= e($t['work_kicker']) ?></span><h2><?= e($t['work_title']) ?></h2></div>
 <div class="work-grid">
 <?php foreach ([['01','w1','w1d','◈'],['02','w2','w2d','⌘'],['03','w3','w3d','⚽'],['04','w4','w4d','♡']] as $item): ?>
 <article class="work-card"><div class="card-top"><span class="card-icon"><?= e($item[3]) ?></span><span class="card-number"><?= e($item[0]) ?></span></div><h3><?= e($t[$item[1]]) ?></h3><p><?= e($t[$item[2]]) ?></p></article>
 <?php endforeach; ?>
 </div></div></section>
<?php endif; ?>
<?php require __DIR__."/includes/public_sections.php"; ?>
<?php if (madokmukto_homepage_section_visible('participate')): ?>
<section class="participate section" id="participate">
 <div class="container">
  <div class="section-heading centered">
   <span class="kicker"><?= e($lang === 'bn' ? 'আপনিও হতে পারেন পরিবর্তনের অংশ' : 'Be part of the change') ?></span>
   <h2><?= e($lang === 'bn' ? 'যেভাবে যুক্ত হতে পারেন' : 'Ways to get involved') ?></h2>
   <p class="participate-intro"><?= e($lang === 'bn' ? 'আপনার সময়, দক্ষতা ও ইতিবাচক উদ্যোগ একটি সচেতন ও মানবিক সমাজ গঠনে ভূমিকা রাখতে পারে।' : 'Your time, skills and positive initiatives can help build a more aware and compassionate community.') ?></p>
  </div>
  <div class="participate-grid">
   <article class="participate-card"><span class="participate-icon">✦</span><h3><?= e($lang === 'bn' ? 'স্বেচ্ছাসেবায় যুক্ত হোন' : 'Volunteer with us') ?></h3><p><?= e($lang === 'bn' ? 'সামাজিক সচেতনতা, শিক্ষা, ক্রীড়া ও মানবিক উদ্যোগে সময় ও দক্ষতা দিয়ে পাশে থাকুন।' : 'Contribute your time and skills to awareness, education, sports and humanitarian initiatives.') ?></p><a href="join.php"><?= e($lang === 'bn' ? 'আবেদন করুন' : 'Apply now') ?> ↗</a></article>
   <article class="participate-card"><span class="participate-icon">◎</span><h3><?= e($lang === 'bn' ? 'নতুন উদ্যোগের প্রস্তাব দিন' : 'Suggest an initiative') ?></h3><p><?= e($lang === 'bn' ? 'আপনার এলাকার প্রয়োজন ও সম্ভাবনা নিয়ে আমাদের সঙ্গে আলোচনা করুন।' : 'Discuss your community’s needs and ideas for constructive local initiatives.') ?></p><a href="contact.php"><?= e($lang === 'bn' ? 'প্রস্তাব জানান' : 'Share an idea') ?> ↗</a></article>
   <article class="participate-card"><span class="participate-icon">♡</span><h3><?= e($lang === 'bn' ? 'সচেতনতা ছড়িয়ে দিন' : 'Spread awareness') ?></h3><p><?= e($lang === 'bn' ? 'মাদক ও জুয়া প্রতিরোধ, শিক্ষা এবং ইতিবাচক যুব উন্নয়নের বার্তা ছড়িয়ে দিন।' : 'Help share messages about prevention, education and positive youth development.') ?></p><?php if (madokmukto_homepage_section_visible('activities')): ?><a href="#activities"><?= e($lang === 'bn' ? 'কার্যক্রম দেখুন' : 'Explore activities') ?> ↗</a><?php else: ?><a href="news.php"><?= e($lang === 'bn' ? 'সর্বশেষ সংবাদ পড়ুন' : 'Read latest updates') ?> ↗</a><?php endif; ?></article>
  </div>
  <div class="trust-note"><span>✓</span><p><?= e($lang === 'bn' ? 'আমাদের অঙ্গীকার: অরাজনৈতিক অবস্থান, স্বেচ্ছাসেবী অংশগ্রহণ, মানবিক মর্যাদা এবং দায়িত্বশীল কার্যক্রম।' : 'Our commitment: non-political values, voluntary participation, human dignity and responsible community work.') ?></p></div>
 </div>
</section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('faq')): ?>
<section class="faq-section section" id="faq">
<div class="container faq-layout">
<div class="section-heading"><span class="kicker"><?= e($lang === 'bn' ? 'সাধারণ জিজ্ঞাসা' : 'Good to know') ?></span><h2><?= e($lang === 'bn' ? 'আপনার কিছু প্রশ্নের উত্তর' : 'Frequently asked questions') ?></h2><p class="faq-intro"><?= e($lang === 'bn' ? 'ফাউন্ডেশন, আমাদের কাজ এবং অংশগ্রহণ সম্পর্কে প্রয়োজনীয় তথ্য।' : 'Helpful information about the foundation, our work and ways to participate.') ?></p><a class="faq-contact-link" href="<?= e(madokmukto_homepage_section_href('contact', 'contact.php')) ?>"><?= e($lang === 'bn' ? 'আরও জানতে যোগাযোগ করুন' : 'Contact us for more information') ?> ↗</a></div>
<div class="faq-list">
<details class="faq-item"><summary><?= e($lang === 'bn' ? 'মাদকমুক্ত ফাউন্ডেশন কী ধরনের সংগঠন?' : 'What kind of organization is Madokmukto Foundation?') ?></summary><p><?= e($lang === 'bn' ? 'এটি একটি অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন। ২০১৫ সাল থেকে যুব উন্নয়ন, শিক্ষা, ক্রীড়া, সচেতনতা ও মানবিক উদ্যোগে কাজ করছে।' : 'It is a non-political, voluntary and social development organization established in 2015, working on youth development, education, sports, awareness and humanitarian initiatives.') ?></p></details>
<details class="faq-item"><summary><?= e($lang === 'bn' ? 'আমি কীভাবে স্বেচ্ছাসেবক হিসেবে যুক্ত হতে পারি?' : 'How can I join as a volunteer?') ?></summary><p><?= e($lang === 'bn' ? 'আপনার আগ্রহ, সময় ও দক্ষতার কথা জানিয়ে যোগাযোগ করুন। উপযুক্ত উদ্যোগে অংশগ্রহণের বিষয়ে আলোচনা করা হবে।' : 'Contact us with your interests, availability and skills. We can discuss suitable ways to participate in our initiatives.') ?></p></details>
<details class="faq-item"><summary><?= e($lang === 'bn' ? 'আমার এলাকার জন্য নতুন উদ্যোগের প্রস্তাব দিতে পারি?' : 'Can I suggest a community initiative?') ?></summary><p><?= e($lang === 'bn' ? 'অবশ্যই। এলাকার প্রয়োজন, সম্ভাব্য উপকারিতা ও আপনার প্রস্তাবের সংক্ষিপ্ত বিবরণ ইমেইলে পাঠাতে পারেন।' : 'Yes. You can email a brief description of the community need, your idea and its potential benefit.') ?></p></details>
<details class="faq-item"><summary><?= e($lang === 'bn' ? 'ফাউন্ডেশন কি রাজনৈতিক সংগঠন?' : 'Is the foundation a political organization?') ?></summary><p><?= e($lang === 'bn' ? 'না। ফাউন্ডেশন অরাজনৈতিক এবং সামাজিক কল্যাণমূলক কার্যক্রমে স্বেচ্ছাসেবী অংশগ্রহণকে গুরুত্ব দেয়।' : 'No. The foundation is non-political and focuses on voluntary participation in community and social development.') ?></p></details>
</div></div></section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('callout')): ?>
<section class="callout"><div class="container callout-inner"><div><span class="kicker light"><?= e($t['nonprofit']) ?></span><h2><?= e($t['join_title']) ?></h2><p><?= e($t['join_text']) ?></p></div><a class="btn btn-light" href="join.php"><?= e($lang === 'bn' ? 'অংশগ্রহণের উপায়' : 'Get involved') ?> <span>↗</span></a></div></section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('contact')): ?>
<section class="contact section" id="contact"><div class="container contact-grid"><div class="section-heading"><span class="kicker"><?= e($t['nav_contact']) ?></span><h2><?= e($t['contact_title']) ?></h2><p class="contact-intro"><?= e($t['tag']) ?></p></div>
 <div class="contact-details"><div class="contact-item"><span class="contact-icon">⌖</span><div><small><?= e($t['address_label']) ?></small><p><?= e($t['address']) ?></p></div></div><div class="contact-item"><span class="contact-icon">@</span><div><small><?= e($t['email_label']) ?></small><p><a href="mailto:<?= e($siteSettings['contact_email']) ?>"><?= e($siteSettings['contact_email']) ?></a><?php if ($siteSettings['contact_phone'] !== ''): ?> · <a href="tel:<?= e($siteSettings['contact_phone']) ?>"><?= e($siteSettings['contact_phone']) ?></a><?php endif; ?></p></div></div><div class="contact-item"><span class="contact-icon">↗</span><div><small>Website</small><p><a href="https://madokmuktofoundation.com">madokmuktofoundation.com</a></p></div></div></div>
</div></section>
<?php endif; ?>
<?php madokmukto_render_facebook_page_embed($lang === 'bn'); ?>
</main>
<!-- Public footer template: preserve the established Foundation footer layout. -->
<footer class="site-footer"><div class="container footer-main">
<div class="footer-about"><a class="footer-brand" href="<?= e(madokmukto_homepage_section_href('hero', '/')) ?>"><?= e($siteSettings['site_name_bn']) ?></a><p><?= e($lang === 'bn' ? 'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন। ২০১৫ সাল থেকে সচেতন, মানবিক ও মাদকমুক্ত সমাজ গঠনে কাজ করছে।' : 'A non-political, voluntary and social development organization working towards an aware, compassionate and drug-free society since 2015.') ?></p></div>
<div class="footer-nav"><strong><?= e($lang === 'bn' ? 'দ্রুত লিংক' : 'Quick links') ?></strong><?php foreach ($footerMenu as $menuItem): ?><a href="<?= e((string)$menuItem['href']) ?>"><?= e((string)($lang === 'bn' ? $menuItem['label_bn'] : $menuItem['label_en'])) ?></a><?php endforeach; ?></div>
<div class="footer-contact"><strong><?= e($t['nav_contact']) ?></strong><span><?= e($t['address']) ?></span><a href="mailto:<?= e($siteSettings['contact_email']) ?>"><?= e($siteSettings['contact_email']) ?></a><?php if ($siteSettings['contact_phone'] !== ''): ?><a href="tel:<?= e($siteSettings['contact_phone']) ?>"><?= e($siteSettings['contact_phone']) ?></a><?php endif; ?><a href="contact.php">যোগাযোগ ফর্ম</a><a href="join.php">সদস্য/স্বেচ্ছাসেবক আবেদন</a><a href="donate.php">সহযোগিতা ও অনুদান</a></div>
</div><div class="container footer-bottom"><p><?= e($t['footer']) ?></p><a href="#main-content"><?= e($lang === 'bn' ? 'উপরে ফিরে যান ↑' : 'Back to top ↑') ?></a></div></footer>
<div class="reading-progress" aria-hidden="true"><span></span></div><button class="back-to-top" type="button" aria-label="<?= e($lang === 'bn' ? 'উপরে ফিরে যান' : 'Back to top') ?>">↑</button>
<script src="assets/js/main.js"></script>
</body></html>