<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'finance.trial_balance');
header('Cache-Control: private, no-store');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
$pdo=admin_pdo();$rows=[];$debitTotal=0.0;$creditTotal=0.0;$error='';
try{
    $rows=$pdo->query("SELECT a.account_code,a.name_bn,a.account_type,COALESCE(SUM(CASE WHEN j.status='posted' THEN l.debit_amount ELSE 0 END),0) AS debit_total,COALESCE(SUM(CASE WHEN j.status='posted' THEN l.credit_amount ELSE 0 END),0) AS credit_total FROM chart_of_accounts a LEFT JOIN journal_lines l ON l.account_id=a.id LEFT JOIN journal_entries j ON j.id=l.journal_entry_id WHERE a.is_group=0 GROUP BY a.id ORDER BY a.account_code")->fetchAll();
    foreach($rows as $row){$debitTotal+=(float)$row['debit_total'];$creditTotal+=(float)$row['credit_total'];}
}catch(Throwable $e){$error='Accounting Migration 020 এখনো প্রয়োগ হয়নি। Super Admin-এর Database Update থেকে প্রয়োগ করুন।';}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Trial Balance | Admin</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"></head><body class="admin-module-page">
<?php admin_render_header($user,'ট্রায়াল ব্যালেন্স','trial-balance'); ?>
<main class="wrap"><h1>Trial Balance · ট্রায়াল ব্যালেন্স</h1><p>শুধুমাত্র অনুমোদিত ও Posted Journal Entry থেকে হিসাব করা হয়েছে। Pending/Rejected ভাউচার অন্তর্ভুক্ত নয়। এটি Legacy আয়-ব্যয়/অনুদান রেজিস্টারের সঙ্গে একত্রিত নয়।</p>
<?php if($error):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?>
<section class="stats"><article class="stat"><small>মোট Debit (BDT)</small><div class="num"><?=number_format($debitTotal,2)?></div></article><article class="stat"><small>মোট Credit (BDT)</small><div class="num"><?=number_format($creditTotal,2)?></div></article><article class="stat"><small>পার্থক্য (BDT)</small><div class="num"><?=number_format($debitTotal-$creditTotal,2)?></div></article></section>
<section class="panel"><h2>হিসাবভিত্তিক Trial Balance</h2><div class="table"><table><thead><tr><th>কোড</th><th>হিসাবের নাম</th><th>ধরন</th><th>Debit (BDT)</th><th>Credit (BDT)</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=admin_escape($r['account_code'])?></td><td><?=admin_escape($r['name_bn'])?></td><td><?=admin_escape($r['account_type'])?></td><td><?=number_format((float)$r['debit_total'],2)?></td><td><?=number_format((float)$r['credit_total'],2)?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5">কোনো Ledger Account নেই।</td></tr><?php endif;?></tbody><tfoot><tr><th colspan="3">সর্বমোট</th><th><?=number_format($debitTotal,2)?></th><th><?=number_format($creditTotal,2)?></th></tr></tfoot></table></div></section>
<p class="muted">Trial Balance সমান না হলে posted journal data ও account mapping অডিট করুন। এই রিপোর্টটি এখনো Balance Sheet বা Cash Flow Statement নয়।</p></main></body></html>