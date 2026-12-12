<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/admin_auth.php';
$user=admin_require_login();
if(!in_array((string)$user['role'],['super_admin','admin','accounts'],true)){http_response_code(403);exit('আর্থিক হিসাব মিলানোর অনুমতি নেই।');}
$pdo=admin_pdo();
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
$from=(string)($_GET['from']??date('Y-m-01'));
$to=(string)($_GET['to']??date('Y-m-d'));
$valid=function($d){if(!is_string($d)||!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$d))return false;$x=DateTime::createFromFormat('!Y-m-d',$d);return $x instanceof DateTime&&$x->format('Y-m-d')===$d;};
if(!$valid($from)||!$valid($to)||$from>$to){http_response_code(400);exit('তারিখের পরিসর সঠিক নয়।');}
$fromDate=new DateTimeImmutable($from);
$toDate=new DateTimeImmutable($to);
if($fromDate->diff($toDate)->days>366){http_response_code(400);exit('একবারে সর্বোচ্চ ৩৬৬ দিনের রিপোর্ট তৈরি করা যাবে।');}
$q=$pdo->prepare("SELECT COUNT(*) donation_count,COALESCE(SUM(d.amount),0) donation_total,
 SUM(CASE WHEN x.ledger_count=1 AND x.match_count=1 THEN 1 ELSE 0 END) matched_count,
 SUM(CASE WHEN x.ledger_count<>1 OR x.match_count<>1 THEN 1 ELSE 0 END) exception_count
 FROM donations d
 LEFT JOIN (SELECT d2.id,COUNT(f.id) ledger_count,
 SUM(CASE WHEN f.transaction_type='income' AND f.amount=d2.amount AND f.transaction_date=DATE(d2.received_at) THEN 1 ELSE 0 END) match_count
 FROM donations d2 LEFT JOIN finance_transactions f ON f.reference_no=d2.receipt_no
 WHERE d2.received_at>=? AND d2.received_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY d2.id) x ON x.id=d.id
 WHERE d.received_at>=? AND d.received_at<DATE_ADD(?,INTERVAL 1 DAY)");
$q->execute([$from,$to,$from,$to]);$summary=$q->fetch(PDO::FETCH_ASSOC);
$q=$pdo->prepare("SELECT d.receipt_no,d.amount donation_amount,d.received_at,COUNT(f.id) ledger_count,
 COALESCE(SUM(CASE WHEN f.transaction_type='income' THEN f.amount ELSE 0 END),0) ledger_income,
 COALESCE(SUM(CASE WHEN f.transaction_type='expense' THEN f.amount ELSE 0 END),0) ledger_expense,
 COALESCE(SUM(CASE WHEN f.transaction_type='income' AND f.amount=d.amount AND f.transaction_date=DATE(d.received_at) THEN 1 ELSE 0 END),0) match_count
 FROM donations d LEFT JOIN finance_transactions f ON f.reference_no=d.receipt_no
 WHERE d.received_at>=? AND d.received_at<DATE_ADD(?,INTERVAL 1 DAY)
 GROUP BY d.id,d.receipt_no,d.amount,d.received_at
 HAVING COUNT(f.id)<>1 OR match_count<>1
 ORDER BY d.id DESC LIMIT 500");
$q->execute([$from,$to]);$exceptions=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare("SELECT f.id,f.transaction_type,f.amount,f.transaction_date,f.reference_no
 FROM finance_transactions f
 WHERE f.reference_no LIKE 'MMF-DON-%' AND f.transaction_date BETWEEN ? AND ?
 AND NOT EXISTS(SELECT 1 FROM donations d WHERE d.receipt_no=f.reference_no)
 ORDER BY f.id DESC LIMIT 500");
$q->execute([$from,$to]);$orphans=$q->fetchAll(PDO::FETCH_ASSOC);
function fre($v):string{return admin_escape((string)($v??'—'));}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>অনুদান হিসাব মিল | মাদকমুক্ত ফাউন্ডেশন</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1150px,calc(100% - 28px));margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{color:#fff;float:right}main{padding:24px 0}.panel,.stat{background:#fff;border:1px solid #e1e9df;border-radius:13px;padding:18px;margin:14px 0}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.num{font-size:23px;font-weight:800;color:#176344}.filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap}label{display:block}input{padding:10px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}button{padding:10px 15px;border:0;border-radius:8px;background:#176344;color:#fff;font:inherit}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:750px}td,th{text-align:left;padding:10px;border-bottom:1px solid #eee;font-size:13px;vertical-align:top}.muted{font-size:13px;color:#718078}.warn{color:#9a4d17;font-weight:700}@media(max-width:760px){.stats{grid-template-columns:repeat(2,1fr)}}@media(max-width:440px){.stats{grid-template-columns:1fr}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified2"></head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · অনুদান হিসাব মিল</strong><a href="finance-report.php">আর্থিক রিপোর্ট</a></div></header><main class="wrap"><h1>অনুদান ও আয়-খাতার মিল যাচাই</h1><p class="muted">এটি শুধু রিপোর্ট। কোনো হিসাব স্বয়ংক্রিয়ভাবে পরিবর্তন বা মুছে ফেলা হয় না। একটি অনুদানের বিপরীতে ঠিক একটি সমপরিমাণ আয়-এন্ট্রি এবং একই তারিখ থাকা প্রত্যাশিত।</p>
<section class="panel"><form class="filters"><div><label>শুরুর তারিখ</label><input type="date" name="from" value="<?=fre($from)?>"></div><div><label>শেষ তারিখ</label><input type="date" name="to" value="<?=fre($to)?>"></div><button>রিপোর্ট দেখুন</button></form></section>
<section class="stats"><article class="stat">অনুদান সংখ্যা<div class="num"><?=number_format((int)$summary['donation_count'])?></div></article><article class="stat">অনুদানের মোট<div class="num">৳<?=number_format((float)$summary['donation_total'],2)?></div></article><article class="stat">মিল পাওয়া<div class="num"><?=number_format((int)$summary['matched_count'])?></div></article><article class="stat">ব্যতিক্রম<div class="num"><?=number_format((int)$summary['exception_count'])?></div></article></section>
<section class="panel"><h2>মিল না পাওয়া / একাধিক এন্ট্রি (সর্বোচ্চ ৫০০)</h2><div class="table"><table><thead><tr><th>রসিদ</th><th>অনুদান</th><th>আয়-এন্ট্রি সংখ্যা</th><th>খাতার আয়</th><th>খাতার ব্যয়</th><th>তারিখ</th></tr></thead><tbody><?php foreach($exceptions as $r):?><tr><td><?=fre($r['receipt_no'])?></td><td>৳<?=number_format((float)$r['donation_amount'],2)?></td><td class="warn"><?=(int)$r['ledger_count']?></td><td>৳<?=number_format((float)$r['ledger_income'],2)?></td><td>৳<?=number_format((float)$r['ledger_expense'],2)?></td><td><?=fre($r['received_at'])?></td></tr><?php endforeach;?><?php if(!$exceptions):?><tr><td colspan="6">এই সময়সীমায় কোনো অনুদান-খাতা অমিল পাওয়া যায়নি।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>রসিদবিহীন অনুদান রেফারেন্স (সর্বোচ্চ ৫০০)</h2><p class="muted">MMF-DON দিয়ে শুরু হওয়া খাতা রেফারেন্স আছে, কিন্তু অনুদান টেবিলে সংশ্লিষ্ট রসিদ পাওয়া যায়নি।</p><div class="table"><table><thead><tr><th>খাতা ID</th><th>ধরন</th><th>পরিমাণ</th><th>তারিখ</th><th>রেফারেন্স</th></tr></thead><tbody><?php foreach($orphans as $r):?><tr><td><?=(int)$r['id']?></td><td><?= $r['transaction_type']==='income'?'আয়':'ব্যয়' ?></td><td>৳<?=number_format((float)$r['amount'],2)?></td><td><?=fre($r['transaction_date'])?></td><td><?=fre($r['reference_no'])?></td></tr><?php endforeach;?><?php if(!$orphans):?><tr><td colspan="5">কোনো রসিদবিহীন MMF-DON রেফারেন্স পাওয়া যায়নি।</td></tr><?php endif;?></tbody></table></div></section>
</main></body></html>