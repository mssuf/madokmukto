<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn','en'], true)) $_SESSION['site_lang'] = $_GET['lang'];
$lang = in_array($_SESSION['site_lang'] ?? 'bn', ['bn','en'], true) ? $_SESSION['site_lang'] : 'bn';
function notices_public_escape($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function notices_public_excerpt(string $value, int $length = 180): string {
    $plain = trim(preg_replace('/\\s+/u', ' ', strip_tags($value)));
    if (function_exists('mb_substr')) return mb_substr($plain, 0, $length, 'UTF-8');
    return preg_match('/^.{0,' . $length . '}/us', $plain, $match) ? $match[0] : '';
}
$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = 10;
try {
    $pdo = require __DIR__ . '/includes/db.php';
    $count = $pdo->query("SELECT COUNT(*) FROM notices WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW()");
    $total = (int)$count->fetchColumn();
    $pages = max(1, (int)ceil($total / $perPage));
    if ($page > $pages) $page = $pages;
    $stmt = $pdo->prepare("SELECT id,title_bn,title_en,body_bn,body_en,published_at FROM notices WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() ORDER BY published_at DESC,id DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Public notices listing failed: ' . $error->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    exit($lang === 'bn' ? 'এই মুহূর্তে নোটিশ লোড করা যাচ্ছে না।' : 'Notices are temporarily unavailable.');
}
$title = $lang === 'bn' ? 'নোটিশ ও ঘোষণা' : 'Notices & Announcements';
$description = $lang === 'bn' ? 'মাদকমুক্ত ফাউন্ডেশনের প্রকাশিত নোটিশ, ঘোষণা ও গুরুত্বপূর্ণ তথ্য।' : 'Published notices, announcements and important updates from Madokmukto Foundation.';
$baseUrl = 'https://madokmuktofoundation.com/notices.php';
$canonical = $lang === 'en' ? $baseUrl . '?lang=en' : $baseUrl;
?><!doctype html>
<html lang="<?=notices_public_escape($lang)?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=notices_public_escape($description)?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="<?=notices_public_escape($canonical)?>">
<link rel="alternate" hreflang="bn-BD" href="<?=notices_public_escape($baseUrl)?>">
<link rel="alternate" hreflang="en" href="<?=notices_public_escape($baseUrl . '?lang=en')?>">
<link rel="alternate" hreflang="x-default" href="<?=notices_public_escape($baseUrl)?>">
<title><?=notices_public_escape($title)?> | <?= $lang === 'bn' ? 'মাদকমুক্ত ফাউন্ডেশন' : 'Madokmukto Foundation' ?></title>
<link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2">
<link rel="stylesheet" href="assets/css/layout-fix.css?v=20261209">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=20261214-brand2">
<style>
.public-notices{max-width:980px;margin:clamp(36px,7vw,76px) auto;padding:0 22px 64px}
.public-notices .eyebrow{color:#276744;font-size:12px;font-weight:800;letter-spacing:.14em}
.public-notices h1{font-size:clamp(30px,5vw,46px);line-height:1.25;margin:10px 0 12px;color:#173f32}
.public-notices .intro{color:#60746a;line-height:1.8;margin-bottom:28px}
.public-notice-card{padding:22px 0;border-bottom:1px solid #e1e9e4}
.public-notice-card h2{font-size:clamp(19px,3vw,24px);line-height:1.5;margin:0 0 8px}
.public-notice-card h2 a{color:#173f32;text-decoration:none}
.public-notice-card h2 a:hover{text-decoration:underline}
.public-notice-card p{line-height:1.85;color:#53675d;margin:0 0 12px;white-space:pre-wrap}
.public-notice-meta{font-size:13px;color:#71847a}
.public-notice-more{color:#276744;font-weight:700;text-decoration:none}
.public-notice-empty{padding:28px 0;color:#60746a}
.public-notice-pagination{display:flex;gap:14px;align-items:center;margin-top:28px;flex-wrap:wrap}
.public-notice-pagination a{color:#276744;font-weight:700}
</style>
</head>
<body>
<div class="utility-bar"><div class="container utility-inner"><span>মাদকমুক্ত ফাউন্ডেশন · স্থাপিত ২০১৫</span><span>অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন</span></div></div>
<header class="site-header"><div class="container nav-wrap">
<a class="brand" href="index.php"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · 2015</small></span></a>
<button class="menu-toggle" type="button" aria-label="<?=$lang==='bn'?'মেনু খুলুন':'Open menu'?>" aria-expanded="false">☰</button>
<nav class="main-nav" aria-label="Main navigation"><a href="index.php"><?=$lang==='bn'?'হোমপেজ':'Home'?></a><a href="index.php#news"><?=$lang==='bn'?'সংবাদ':'News'?></a><a href="notices.php"><?=$lang==='bn'?'নোটিশ':'Notices'?></a><a href="index.php#activities"><?=$lang==='bn'?'কার্যক্রম':'Activities'?></a><a class="nav-cta" href="contact.php"><?=$lang==='bn'?'যোগাযোগ':'Contact'?> ↗</a><a class="lang-switch" href="?lang=<?=$lang==='bn'?'en':'bn'?>"><?=$lang==='bn'?'EN':'বাংলা'?></a></nav>
</div></header>
<main class="public-notices">
<span class="eyebrow">FOUNDATION UPDATES</span>
<h1><?=$lang==='bn'?'নোটিশ ও ঘোষণা':'Notices & Announcements'?></h1>
<p class="intro"><?=$lang==='bn'?'ফাউন্ডেশনের প্রকাশিত নোটিশ ও গুরুত্বপূর্ণ ঘোষণা এখানে পাওয়া যাবে।':'Official notices and important announcements from the Foundation are listed here.'?></p>
<?php foreach ($notices as $notice): $itemTitle = $lang==='bn' ? $notice['title_bn'] : ($notice['title_en'] ?: $notice['title_bn']); $itemBody = $lang==='bn' ? $notice['body_bn'] : ($notice['body_en'] ?: $notice['body_bn']); ?>
<article class="public-notice-card">
<h2><a href="notice.php?id=<?=(int)$notice['id']?>&amp;lang=<?=notices_public_escape($lang)?>"><?=notices_public_escape($itemTitle)?></a></h2>
<p><?=notices_public_escape(notices_public_excerpt((string)$itemBody))?></p>
<div class="public-notice-meta"><?=notices_public_escape(date('d-m-Y', strtotime((string)$notice['published_at'])))?></div>
<a class="public-notice-more" href="notice.php?id=<?=(int)$notice['id']?>&amp;lang=<?=notices_public_escape($lang)?>"><?=$lang==='bn'?'বিস্তারিত পড়ুন':'Read full notice'?> →</a>
</article>
<?php endforeach; ?>
<?php if (!$notices): ?><p class="public-notice-empty"><?=$lang==='bn'?'এই মুহূর্তে কোনো প্রকাশিত নোটিশ নেই।':'There are no published notices at this time.'?></p><?php endif; ?>
<?php if ($pages > 1): ?><nav class="public-notice-pagination" aria-label="<?=$lang==='bn'?'নোটিশ পৃষ্ঠা':'Notice pages'?>"><span><?=$lang==='bn'?'পৃষ্ঠা':'Page'?> <?=$page?> / <?=$pages?></span><?php if($page>1):?><a href="?p=<?=$page-1?>&amp;lang=<?=notices_public_escape($lang)?>"><?=$lang==='bn'?'আগের':'Previous'?></a><?php endif;?><?php if($page<$pages):?><a href="?p=<?=$page+1?>&amp;lang=<?=notices_public_escape($lang)?>"><?=$lang==='bn'?'পরের':'Next'?></a><?php endif;?></nav><?php endif; ?>
</main>
<footer class="site-footer"><div class="container footer-inner"><a href="index.php"><?=$lang==='bn'?'মাদকমুক্ত ফাউন্ডেশন':'Madokmukto Foundation'?></a><p>© <?=date('Y')?> Madokmukto Foundation</p></div></footer>
<script src="assets/js/main.js"></script>
</body></html>
