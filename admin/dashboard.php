<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
$pdo = admin_pdo();
$role = (string) $user['role'];
$canContent = in_array($role, ['super_admin', 'admin', 'editor'], true);
$canFinance = in_array($role, ['super_admin', 'admin', 'accounts'], true);
$canAudit = in_array($role, ['super_admin', 'admin'], true);

function dashboard_count(PDO $pdo, string $table)
{
    $allowed = ['members', 'volunteers', 'news_posts', 'activities', 'donations', 'contact_messages', 'campaigns', 'household_support_cases', 'development_issues'];
    if (!in_array($table, $allowed, true)) return null;
    try { return (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn(); }
    catch (Throwable $error) {
        error_log('Dashboard count failed for ' . $table . ': ' . $error->getMessage());
        return null;
    }
}

$counts = [];
if ($canContent) {
    $counts = [
        ['সদস্য', 'members', 'users'],
        ['স্বেচ্ছাসেবক', 'volunteers', 'hand-heart'],
        ['সংবাদ', 'news_posts', 'newspaper'],
        ['কার্যক্রম', 'activities', 'calendar'],
        ['তহবিল ও প্রকল্প', 'campaigns', 'folder-kanban'],
        ['পরিবারের সহায়তা তথ্য', 'household_support_cases', 'hand-heart'],
        ['উন্নয়ন সমস্যা', 'development_issues', 'map-pin'],
        ['যোগাযোগ বার্তা', 'contact_messages', 'mail'],
    ];
}
if ($canFinance) {
    $counts[] = ['অনুদান রেকর্ড', 'donations', 'wallet'];
}
$balance = null;
if ($canFinance) {
    try {
        $balance = $pdo->query(
            "SELECT COALESCE(SUM(CASE WHEN transaction_type='income' THEN amount ELSE -amount END),0)
             FROM finance_transactions"
        )->fetchColumn();
    } catch (Throwable $error) { $balance = null; }
}

?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>অ্যাডমিন ড্যাশবোর্ড | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}
header{background:#103b31;color:#fff;padding:17px 0}.wrap{width:min(1120px,calc(100% - 32px));margin:auto}
.top{display:flex;justify-content:space-between;align-items:center;gap:16px}.brand{font-weight:800;font-size:19px}.sub{font-size:12px;color:#c4d6cb}
.logout button{background:transparent;color:#fff;border:1px solid #6c8d7e;border-radius:9px;padding:9px 13px;font:inherit;cursor:pointer}
main{padding:32px 0 60px}.welcome{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:24px}.welcome h1{margin:0;font-size:28px}.welcome p{margin:5px 0 0;color:#718078}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:15px}.card{background:#fff;border:1px solid #e1e9df;border-radius:15px;padding:20px;box-shadow:0 7px 24px #173d2c08}.card small{color:#728178}.num{font-size:31px;font-weight:800;margin-top:5px;color:#176344}
.section{margin-top:24px}.section h2{font-size:19px;margin:0 0 13px}.links{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}.link{display:block;background:#fff;border:1px solid #e1e9df;border-radius:12px;padding:17px;color:#1b4a39;font-weight:700}.link span{display:block;font-weight:400;color:#748078;font-size:13px;margin-top:4px}
.note{margin-top:22px;padding:15px 17px;border-radius:12px;background:#edf4e7;color:#526b4a;font-size:14px;line-height:1.7}
.admin-tools{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 16px}.admin-tools input{flex:1;min-width:220px;max-width:460px}.admin-tools button{min-height:44px;border:1px solid #d8e4d4;border-radius:10px;padding:9px 15px;background:#fff;color:#24563e;font:inherit;font-weight:700;cursor:pointer}.admin-tools .result-count{font-size:13px;color:#718078}.link[hidden]{display:none!important}.empty-filter{display:none;padding:18px;border:1px dashed #cbdac5;border-radius:12px;color:#718078;background:#fff}.empty-filter.show{display:block}.top{position:relative}.brand:before{content:"";display:inline-block;width:9px;height:9px;border-radius:50%;background:#cce982;margin-right:9px;box-shadow:0 0 0 5px #cce98222}
@media(max-width:600px){.welcome{align-items:flex-start;flex-direction:column}.welcome h1{font-size:24px}}
</style>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-sticky1">
</head>
<body>
<header><div class="wrap top"><div><div class="brand">মাদকমুক্ত ফাউন্ডেশন</div><div class="sub">প্রশাসনিক ড্যাশবোর্ড</div></div>
<form class="logout" method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><button type="submit">লগআউট</button></form></div></header>
<main class="wrap">
<div class="welcome"><div><h1>স্বাগতম, <?= admin_escape((string) $user['name']) ?></h1><p>ভূমিকা: <?= admin_escape((string) $user['role']) ?> · সর্বশেষ ড্যাশবোর্ড সারাংশ</p></div></div>
<section class="grid" aria-label="সিস্টেমের সারাংশ">
<?php foreach ($counts as $count): $label = $count[0]; $table = $count[1]; $countValue = dashboard_count($pdo, $table); ?><article class="card"><small><?= admin_escape($label) ?></small><div class="num"><?= $countValue === null ? '—' : number_format($countValue) ?></div></article><?php endforeach; ?>
<?php if ($canFinance): ?><article class="card"><small>নিট আয়-ব্যয়ের হিসাব (BDT)</small><div class="num"><?= $balance === null ? '—' : number_format((float) $balance, 2) ?></div></article><?php endif; ?>
</section>
<section class="section"><h2>প্রশাসনিক বিভাগ</h2><div class="admin-tools"><input id="module-search" type="search" placeholder="বিভাগ খুঁজুন… ( / )" aria-label="প্রশাসনিক বিভাগ খুঁজুন" autocomplete="off"><span class="result-count" id="module-result-count" aria-live="polite">সব বিভাগ</span><button type="button" id="refresh-dashboard">↻ রিফ্রেশ</button></div><div class="links" id="admin-module-links">
<a class="link" href="../index.php">মূল ওয়েবসাইট<span>পাবলিক হোমপেজ দেখুন</span></a>
<a class="link" href="account.php">আমার অ্যাকাউন্ট<span>নিজের পাসওয়ার্ড পরিবর্তন করুন</span></a>
<?php if ($role === 'super_admin'): ?>
<a class="link" href="users.php">অ্যাডমিন অ্যাকাউন্ট<span>নতুন অ্যাডমিন, দায়িত্ব ও অ্যাকাউন্ট নিয়ন্ত্রণ</span></a>
<a class="link" href="database-update.php">ডেটাবেজ আপডেট<span>নিরাপদে প্রয়োজনীয় টেবিল ও সংস্করণ আপডেট করুন</span></a>
<?php endif; ?>
<?php if ($canContent): ?>
<a class="link" href="members.php">সদস্য ব্যবস্থাপনা<span>নিবন্ধন, তালিকা ও অনুমোদন</span></a>
<a class="link" href="volunteers.php">স্বেচ্ছাসেবক ব্যবস্থাপনা<span>নিবন্ধন, তালিকা ও অনুমোদন</span></a>
<a class="link" href="contact-messages.php">যোগাযোগ বার্তা<span>ওয়েবসাইট থেকে পাওয়া বার্তা দেখুন ও অবস্থা হালনাগাদ করুন</span></a>
<a class="link" href="news.php">সংবাদ ব্যবস্থাপনা<span>সংবাদ ও প্রেস রিলিজ তৈরি</span></a>
<a class="link" href="activities.php">কার্যক্রম ব্যবস্থাপনা<span>ইভেন্ট ও সামাজিক কার্যক্রম যুক্ত করুন</span></a>
<a class="link" href="campaigns.php">তহবিল ও প্রকল্প ব্যবস্থাপনা<span>তহবিল, প্রকল্প, লক্ষ্যমাত্রা ও প্রকাশের অবস্থা পরিচালনা করুন</span></a>
<a class="link" href="community-data.php">জনকল্যাণ ও স্থানীয় উন্নয়ন<span>ইউনিয়ন, পৌরসভা, পরিবার, সরকারি সহায়তা ও উন্নয়ন সমস্যা পরিচালনা করুন</span></a>
<a class="link" href="pages.php">পেজ ও কনটেন্ট<span>বাংলা ও ইংরেজি পেজ তৈরি ও সম্পাদনা</span></a>
<a class="link" href="gallery.php">মিডিয়া গ্যালারি<span>নিরাপদ ছবি আপলোড ও প্রকাশনা</span></a>
<?php endif; ?>
<?php if ($canFinance): ?>
<a class="link" href="donation-payments.php">বিকাশ / নগদ পেমেন্ট যাচাই<span>পেমেন্ট নম্বর সেটিংস, জমা যাচাই ও অনুমোদন</span></a>
<a class="link" href="finance.php">আর্থিক ব্যবস্থাপনা<span>অনুদান, রসিদ ও আয়-ব্যয়ের হিসাব</span></a>
<a class="link" href="finance-report.php">আর্থিক রিপোর্ট<span>মাসিক/বার্ষিক সময়সীমা অনুযায়ী রিপোর্ট</span></a>
<a class="link" href="finance-adjustments.php">হিসাব সংশোধন ও অনুমোদন<span>সংশোধনের আবেদন, পর্যালোচনা ও হিসাবের ইতিহাস</span></a>
<?php endif; ?>
<?php if ($canAudit): ?>
<a class="link" href="audit-logs.php">নিরাপত্তা অডিট লগ<span>প্রশাসনিক লগইন ও গুরুত্বপূর্ণ পরিবর্তনের রেকর্ড</span></a>
<?php endif; ?>
</div></section>
<div class="note">আপনার নির্ধারিত দায়িত্ব অনুযায়ী প্রশাসনিক বিভাগ ও সারাংশ দেখানো হচ্ছে। প্রয়োজনীয় কোনো বিভাগের অনুমতি না থাকলে Super Admin-এর সঙ্গে যোগাযোগ করুন।</div>
</main><script>\n(function(){\n var search=document.getElementById("module-search");\n var list=document.getElementById("admin-module-links");\n var count=document.getElementById("module-result-count");\n var empty=document.getElementById("module-empty");\n var refresh=document.getElementById("refresh-dashboard");\n if(!search||!list)return;\n var links=Array.prototype.slice.call(list.querySelectorAll(".link"));\n function filter(){var q=search.value.trim().toLocaleLowerCase();var shown=0;links.forEach(function(link){var match=!q||link.textContent.toLocaleLowerCase().indexOf(q)!==-1;link.hidden=!match;if(match)shown++;});if(count)count.textContent=q?(shown+"টি বিভাগ পাওয়া গেছে"):(links.length+"টি বিভাগ");if(empty)empty.classList.toggle("show",shown===0);}\n search.addEventListener("input",filter);\n if(refresh)refresh.addEventListener("click",function(){window.location.reload();});\n document.addEventListener("keydown",function(event){if(event.key==="/"&&!event.ctrlKey&&!event.metaKey&&!event.altKey&&document.activeElement!==search){event.preventDefault();search.focus();}});\n filter();\n})();\n</script></body></html>
