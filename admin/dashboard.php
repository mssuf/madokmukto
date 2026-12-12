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
<link rel="stylesheet" href="../assets/css/admin-dashboard.css?v=20261213-dashboard1">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-dashboard1">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-sticky1">
</head>
<body>
<header><div class="wrap top"><div><div class="brand">মাদকমুক্ত ফাউন্ডেশন</div><div class="sub">প্রশাসনিক ড্যাশবোর্ড</div></div>
<form class="logout" method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><button type="submit">লগআউট</button></form></div></header>
<main class="wrap">
<div class="welcome"><div><div class="eyebrow">FOUNDATION MANAGEMENT CENTER</div><h1>স্বাগতম, <?= admin_escape((string) $user['name']) ?></h1><p>ভূমিকা: <?= admin_escape((string) $user['role']) ?> · সর্বশেষ ড্যাশবোর্ড সারাংশ</p><div id="dashboard-date" class="dashboard-date"></div></div><div class="welcome-mark" aria-hidden="true">মা.সু</div></div>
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
</div><div class="empty-filter" id="module-empty" role="status">কোনো বিভাগ পাওয়া যায়নি। অন্য শব্দ দিয়ে খুঁজুন।</div></section>
<div class="note">আপনার নির্ধারিত দায়িত্ব অনুযায়ী প্রশাসনিক বিভাগ ও সারাংশ দেখানো হচ্ছে। প্রয়োজনীয় কোনো বিভাগের অনুমতি না থাকলে Super Admin-এর সঙ্গে যোগাযোগ করুন।</div>
</main><script>
(function(){
 var search=document.getElementById("module-search");\n var list=document.getElementById("admin-module-links");\n var count=document.getElementById("module-result-count");\n var empty=document.getElementById("module-empty");\n var refresh=document.getElementById("refresh-dashboard");\n if(!search||!list)return;\n var links=Array.prototype.slice.call(list.querySelectorAll(".link"));\n function filter(){var q=search.value.trim().toLocaleLowerCase();var shown=0;links.forEach(function(link){var match=!q||link.textContent.toLocaleLowerCase().indexOf(q)!==-1;link.hidden=!match;if(match)shown++;});if(count)count.textContent=q?(shown+"টি বিভাগ পাওয়া গেছে"):(links.length+"টি বিভাগ");if(empty)empty.classList.toggle("show",shown===0);}\n search.addEventListener("input",filter);\n if(refresh)refresh.addEventListener("click",function(){window.location.reload();});\n document.addEventListener("keydown",function(event){if(event.key==="/"&&!event.ctrlKey&&!event.metaKey&&!event.altKey&&document.activeElement!==search){event.preventDefault();search.focus();}});
 var dateNode=document.getElementById("dashboard-date");if(dateNode){dateNode.textContent=new Intl.DateTimeFormat("bn-BD",{dateStyle:"full"}).format(new Date());}\n filter();\n})();
</script></body></html>
