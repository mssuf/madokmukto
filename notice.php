<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn','en'], true)) $_SESSION['site_lang'] = $_GET['lang'];
$lang = in_array($_SESSION['site_lang'] ?? 'bn', ['bn','en'], true) ? $_SESSION['site_lang'] : 'bn';
function notice_public_escape($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(404); exit($lang==='bn'?'নোটিশ পাওয়া যায়নি।':'Notice not found.'); }
try {
    $pdo = require __DIR__ . '/includes/db.php';
    $stmt = $pdo->prepare("SELECT id,title_bn,title_en,body_bn,body_en,published_at,updated_at FROM notices WHERE id=? AND status='published' AND published_at IS NOT NULL AND published_at<=NOW() LIMIT 1");
    $stmt->execute([(int)$id]);
    $notice = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Public notice detail failed: ' . $error->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    exit($lang==='bn'?'এই মুহূর্তে নোটিশ লোড করা যাচ্ছে না।':'Notice is temporarily unavailable.');
}
if (!$notice) { http_response_code(404); exit($lang==='bn'?'নোটিশ পাওয়া যায়নি।':'Notice not found.'); }
$title = $lang==='bn' ? $notice['title_bn'] : ($notice['title_en'] ?: $notice['title_bn']);
$body = $lang==='bn' ? $notice['body_bn'] : ($notice['body_en'] ?: $notice['body_bn']);
$plain = trim(preg_replace('/\\s+/u', ' ', strip_tags((string)$body)));
if (function_exists('mb_substr')) $description = mb_substr($plain, 0, 160, 'UTF-8');
else $description = preg_match('/^.{0,160}/us', $plain, $match) ? $match[0] : '';
$baseUrl = 'https://madokmuktofoundation.com/notice.php?id=' . (int)$notice['id'];
$canonical = $lang==='en' ? $baseUrl . '&lang=en' : $baseUrl;
$schema = ['@context'=>'https://schema.org','@type'=>'NewsArticle','headline'=>(string)$title,'description'=>$description,'datePublished'=>(string)$notice['published_at'],'dateModified'=>(string)$notice['updated_at'],'inLanguage'=>$lang==='bn'?'bn-BD':'en','mainEntityOfPage'=>$canonical,'publisher'=>['@type'=>'Organization','name'=>'Madokmukto Foundation','url'=>'https://madokmuktofoundation.com/']];
$schemaJson = json_encode($schema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);
?><!doctype html>
<html lang="<?=notice_public_escape($lang)?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=notice_public_escape($description)?>"><meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="<?=notice_public_escape($canonical)?>">
<link rel="alternate" hreflang="bn-BD" href="<?=notice_public_escape($baseUrl)?>">
<link rel="alternate" hreflang="en" href="<?=notice_public_escape($baseUrl.'&lang=en')?>">
<link rel="alternate" hreflang="x-default" href="<?=notice_public_escape($baseUrl)?>">
<meta property="og:type" content="article"><meta property="og:site_name" content="Madokmukto Foundation"><meta property="og:title" content="<?=notice_public_escape($title)?>"><meta property="og:description" content="<?=notice_public_escape($description)?>"><meta property="og:url" content="<?=notice_public_escape($canonical)?>">
<script type="application/ld+json"><?=$schemaJson?></script>
<title><?=notice_public_escape($title)?> | <?=$lang==='bn'?'মাদকমুক্ত ফাউন্ডেশন':'Madokmukto Foundation'?></title>
<link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2"><link rel="stylesheet" href="assets/css/layout-fix.css?v=20261209">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=20261214-brand2">
<style>.public-notice-article{max-width:850px;margin:clamp(36px,7vw,76px) auto;padding:0 22px 64px}.public-notice-article h1{font-size:clamp(30px,5vw,46px);line-height:1.35;color:#173f32}.public-notice-article .date{color:#71847a;font-size:14px}.public-notice-article .body{white-space:pre-wrap;overflow-wrap:anywhere;line-height:2;font-size:18px;color:#344b40}.public-notice-article .back{color:#276744;font-weight:700;text-decoration:none}</style>
</head><body>
<div class="utility-bar"><div class="container utility-inner"><span>মাদকমুক্ত ফাউন্ডেশন · স্থাপিত ২০১৫</span><span>অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন</span></div></div>
<header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.php"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · 2015</small></span></a><button class="menu-toggle" type="button" aria-label="<?=$lang==='bn'?'মেনু খুলুন':'Open menu'?>" aria-expanded="false">☰</button><nav class="main-nav" aria-label="Main navigation"><a href="index.php"><?=$lang==='bn'?'হোমপেজ':'Home'?></a><a href="notices.php"><?=$lang==='bn'?'সব নোটিশ':'All notices'?></a><a href="index.php#news"><?=$lang==='bn'?'সংবাদ':'News'?></a><a href="contact.php"><?=$lang==='bn'?'যোগাযোগ':'Contact'?></a><a class="lang-switch" href="?id=<?=(int)$notice['id']?>&amp;lang=<?=$lang==='bn'?'en':'bn'?>"><?=$lang==='bn'?'EN':'বাংলা'?></a></nav></div></header>
<main class="public-notice-article"><a class="back" href="notices.php?lang=<?=notice_public_escape($lang)?>">← <?=$lang==='bn'?'সব নোটিশ':'All notices'?></a><p class="date"><?=notice_public_escape(date('d-m-Y H:i',strtotime((string)$notice['published_at'])))?></p><h1><?=notice_public_escape($title)?></h1><div class="body"><?=notice_public_escape($body)?></div></main>
<footer class="site-footer"><div class="container footer-inner"><a href="index.php"><?=$lang==='bn'?'মাদকমুক্ত ফাউন্ডেশন':'Madokmukto Foundation'?></a><p>© <?=date('Y')?> Madokmukto Foundation</p></div></footer>
<script src="assets/js/main.js"></script></body></html>
