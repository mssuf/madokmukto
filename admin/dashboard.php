<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
$pdo = admin_pdo();

function dashboard_count(PDO $pdo, string $table): int
{
    $allowed = ['members', 'volunteers', 'news_posts', 'activities', 'donations'];
    if (!in_array($table, $allowed, true)) return 0;
    try { return (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn(); }
    catch (Throwable $error) { return 0; }
}

$counts = [
    ['সদস্য', 'members', 'users'],
    ['স্বেচ্ছাসেবক', 'volunteers', 'hand-heart'],
    ['সংবাদ', 'news_posts', 'newspaper'],
    ['কার্যক্রম', 'activities', 'calendar'],
    ['অনুদান রেকর্ড', 'donations', 'wallet'],
];
$balance = null;
try {
    $balance = $pdo->query(
        "SELECT COALESCE(SUM(CASE WHEN transaction_type='income' THEN amount ELSE -amount END),0)
         FROM finance_transactions"
    )->fetchColumn();
} catch (Throwable $error) { $balance = null; }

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
@media(max-width:600px){.welcome{align-items:flex-start;flex-direction:column}.welcome h1{font-size:24px}}
</style>
</head>
<body>
<header><div class="wrap top"><div><div class="brand">মাদকমুক্ত ফাউন্ডেশন</div><div class="sub">প্রশাসনিক ড্যাশবোর্ড</div></div>
<form class="logout" method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><button type="submit">লগআউট</button></form></div></header>
<main class="wrap">
<div class="welcome"><div><h1>স্বাগতম, <?= admin_escape((string) $user['name']) ?></h1><p>ভূমিকা: <?= admin_escape((string) $user['role']) ?> · সর্বশেষ ড্যাশবোর্ড সারাংশ</p></div></div>
<section class="grid" aria-label="সিস্টেমের সারাংশ">
<?php foreach ($counts as $count): $label = $count[0]; $table = $count[1]; ?><article class="card"><small><?= admin_escape($label) ?></small><div class="num"><?= number_format(dashboard_count($pdo, $table)) ?></div></article><?php endforeach; ?>
<article class="card"><small>নিট আয়-ব্যয়ের হিসাব (BDT)</small><div class="num"><?= $balance === null ? '—' : number_format((float) $balance, 2) ?></div></article>
</section>
<section class="section"><h2>প্রশাসনিক বিভাগ</h2><div class="links">
<a class="link" href="../index.php">মূল ওয়েবসাইট<span>পাবলিক হোমপেজ দেখুন</span></a>
<a class="link" href="members.php">সদস্য ব্যবস্থাপনা<span>নিবন্ধন, তালিকা ও অনুমোদন</span></a>
<a class="link" href="volunteers.php">স্বেচ্ছাসেবক ব্যবস্থাপনা<span>নিবন্ধন, তালিকা ও অনুমোদন</span></a>
<a class="link" href="news.php">সংবাদ ব্যবস্থাপনা<span>সংবাদ ও প্রেস রিলিজ তৈরি</span></a>
<a class="link" href="activities.php">কার্যক্রম ব্যবস্থাপনা<span>ইভেন্ট ও সামাজিক কার্যক্রম যুক্ত করুন</span></a>
<a class="link" href="finance.php">আর্থিক ব্যবস্থাপনা<span>অনুদান, রসিদ ও আয়-ব্যয়ের হিসাব</span></a>
<a class="link" href="finance-report.php">আর্থিক রিপোর্ট<span>মাসিক/বার্ষিক সময়সীমা অনুযায়ী রিপোর্ট</span></a>
<a class="link" href="pages.php">পেজ ও কনটেন্ট<span>বাংলা ও ইংরেজি পেজ তৈরি ও সম্পাদনা</span></a>
<a class="link" href="gallery.php">মিডিয়া গ্যালারি<span>নিরাপদ ছবি আপলোড ও প্রকাশনা</span></a>
<a class="link" href="audit-logs.php">নিরাপত্তা অডিট লগ<span>প্রশাসনিক লগইন ও গুরুত্বপূর্ণ পরিবর্তনের রেকর্ড · Admin/Super Admin</span></a>
<a class="link" href="index.php">ড্যাশবোর্ড<span>সিস্টেমের বর্তমান সারাংশ</span></a>
</div></section>
<div class="note">প্রশাসনিক কার্যক্রমের গুরুত্বপূর্ণ রেকর্ড অডিট লগে সংরক্ষিত হয়। অডিট লগ শুধু Super Admin ও Admin দেখতে পারবেন। সদস্য, স্বেচ্ছাসেবক, সংবাদ, কার্যক্রম, পেজ, গ্যালারি ও আর্থিক তথ্য ব্যবস্থাপনায় দায়িত্ব অনুযায়ী অনুমতি ব্যবহার করুন।</div>
</main></body></html>
