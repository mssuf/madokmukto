<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn','en'], true)) $_SESSION['site_lang'] = $_GET['lang'];
$lang = in_array($_SESSION['site_lang'] ?? 'bn', ['bn','en'], true) ? $_SESSION['site_lang'] : 'bn';
function public_org_escape($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
try {
    $pdo = require __DIR__ . '/includes/db.php';
    // Publish only active committee members. Private phone/email fields are deliberately not selected.
    // A member assigned to an inactive department is hidden until the department is reactivated or reassigned.
    $stmt = $pdo->query("SELECT cm.id,cm.name_bn,cm.name_en,cm.designation_bn,cm.designation_en,cm.term_start,cm.term_end,d.name_bn AS department_bn,d.name_en AS department_en
        FROM committee_members cm
        LEFT JOIN departments d ON d.id=cm.department_id AND d.status='active'
        WHERE cm.status='active'
          AND (cm.term_start IS NULL OR cm.term_start<=CURDATE())
          AND (cm.term_end IS NULL OR cm.term_end>=CURDATE())
          AND (cm.department_id IS NULL OR d.id IS NOT NULL)
        ORDER BY COALESCE(d.name_bn,'') ASC,cm.sort_order ASC,cm.id ASC");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Public organization directory failed: ' . $error->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    exit($lang==='bn'?'প্রাতিষ্ঠানিক তথ্য এই মুহূর্তে পাওয়া যাচ্ছে না।':'Organization information is temporarily unavailable.');
}
$groups = [];
foreach ($members as $member) {
    $groupName = $lang==='bn'
        ? ((string)($member['department_bn'] ?? '') ?: 'কেন্দ্রীয় কমিটি')
        : ((string)($member['department_en'] ?? '') ?: ((string)($member['department_bn'] ?? '') ?: 'Central Committee'));
    if (!isset($groups[$groupName])) $groups[$groupName] = [];
    $groups[$groupName][] = $member;
}
$pageTitle = $lang==='bn'?'আমাদের সংগঠন':'Our Organization';
$description = $lang==='bn'?'মাদকমুক্ত ফাউন্ডেশনের প্রকাশিত সক্রিয় কমিটি ও সাংগঠনিক কাঠামো।':'Published active committee and organizational structure of Madokmukto Foundation.';
$canonical = 'https://madokmuktofoundation.com/organization.php' . ($lang==='en'?'?lang=en':'');
?><!doctype html>
<html lang="<?=public_org_escape($lang)?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=public_org_escape($description)?>"><meta name="robots" content="index,follow">
<link rel="canonical" href="<?=public_org_escape($canonical)?>">
<link rel="alternate" hreflang="bn-BD" href="https://madokmuktofoundation.com/organization.php">
<link rel="alternate" hreflang="en" href="https://madokmuktofoundation.com/organization.php?lang=en">
<title><?=public_org_escape($pageTitle)?> | <?=$lang==='bn'?'মাদকমুক্ত ফাউন্ডেশন':'Madokmukto Foundation'?></title>
<link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2"><link rel="stylesheet" href="assets/css/layout-fix.css?v=20261209">
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=20261214-brand2">
<style>
.public-org{max-width:1080px;margin:clamp(36px,7vw,76px) auto;padding:0 22px 64px}
.public-org .eyebrow{color:#276744;font-size:12px;font-weight:800;letter-spacing:.14em}
.public-org h1{font-size:clamp(30px,5vw,46px);line-height:1.25;color:#173f32;margin:10px 0}
.public-org .intro{color:#60746a;line-height:1.8;margin-bottom:30px}
.public-org-group{margin:28px 0 36px}
.public-org-group h2{font-size:clamp(20px,3vw,27px);color:#173f32;border-bottom:1px solid #dce7e0;padding-bottom:12px}
.public-org-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:14px}
.public-org-card{background:#fff;border:1px solid #e1e9e4;border-radius:14px;padding:18px;box-shadow:0 5px 18px rgba(20,55,40,.05)}
.public-org-card h3{font-size:18px;margin:0 0 7px;color:#173f32}
.public-org-card p{margin:0;color:#53675d;line-height:1.7}
.public-org-card small{display:block;color:#71847a;margin-top:10px}
.public-org-empty{padding:24px;border:1px dashed #cbd9d0;border-radius:12px;color:#60746a}
</style></head><body>
<div class="utility-bar"><div class="container utility-inner"><span>মাদকমুক্ত ফাউন্ডেশন · স্থাপিত ২০১৫</span><span>অরাজনৈতিক · স্বেচ্ছাসেবী · সামাজিক উন্নয়ন</span></div></div>
<header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.php"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · 2015</small></span></a><button class="menu-toggle" type="button" aria-label="<?=$lang==='bn'?'মেনু খুলুন':'Open menu'?>" aria-expanded="false">☰</button><nav class="main-nav" aria-label="Main navigation"><a href="index.php"><?=$lang==='bn'?'হোমপেজ':'Home'?></a><a href="organization.php"><?=$lang==='bn'?'সংগঠন':'Organization'?></a><a href="notices.php"><?=$lang==='bn'?'নোটিশ':'Notices'?></a><a href="contact.php"><?=$lang==='bn'?'যোগাযোগ':'Contact'?></a><a class="lang-switch" href="?lang=<?=$lang==='bn'?'en':'bn'?>"><?=$lang==='bn'?'EN':'বাংলা'?></a></nav></div></header>
<main class="public-org"><span class="eyebrow">FOUNDATION STRUCTURE</span><h1><?=$lang==='bn'?'আমাদের সংগঠন':'Our Organization'?></h1><p class="intro"><?=$lang==='bn'?'প্রকাশের জন্য অনুমোদিত সক্রিয় কমিটি সদস্য ও সাংগঠনিক বিভাগসমূহ।':'Active committee members and departments approved for public display.'?></p>
<?php foreach($groups as $groupName=>$groupMembers): ?><section class="public-org-group"><h2><?=public_org_escape($groupName)?></h2><div class="public-org-grid"><?php foreach($groupMembers as $member): $memberName=$lang==='bn'?$member['name_bn']:($member['name_en']?:$member['name_bn']); $designation=$lang==='bn'?$member['designation_bn']:($member['designation_en']?:$member['designation_bn']); ?><article class="public-org-card"><h3><?=public_org_escape($memberName)?></h3><p><?=public_org_escape($designation)?></p><?php if(!empty($member['term_start'])||!empty($member['term_end'])):?><small><?=$lang==='bn'?'মেয়াদ':'Term'?>: <?=public_org_escape($member['term_start']?:'—')?> — <?=public_org_escape($member['term_end']?:'—')?></small><?php endif;?></article><?php endforeach;?></div></section><?php endforeach;?>
<?php if(!$members):?><p class="public-org-empty"><?=$lang==='bn'?'প্রকাশের জন্য কোনো সক্রিয় কমিটি তথ্য এখনো যুক্ত করা হয়নি।':'No active committee information is currently published.'?></p><?php endif;?>
</main><footer class="site-footer"><div class="container footer-inner"><a href="index.php"><?=$lang==='bn'?'মাদকমুক্ত ফাউন্ডেশন':'Madokmukto Foundation'?></a><p>© <?=date('Y')?> Madokmukto Foundation</p></div></footer><script src="assets/js/main.js"></script></body></html>
