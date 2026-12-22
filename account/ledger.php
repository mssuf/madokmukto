<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_finance.php';
$uid=personal_finance_user_id();$pdo=personal_pdo();
$q=$pdo->prepare('SELECT id FROM personal_finance_books WHERE personal_user_id=:uid AND is_archived=0 ORDER BY is_default DESC,id LIMIT 1');$q->execute(['uid'=>$uid]);$first=(int)$q->fetchColumn();
if(!$first)$first=personal_finance_create_defaults($pdo,$uid,'আমার ব্যক্তিগত হিসাব','personal');
$bookId=(int)($_SESSION['personal_finance_book_id']??$first);$book=personal_finance_book($pdo,$uid,$bookId);
$from=(string)($_GET['from']??date('Y-01-01'));$to=(string)($_GET['to']??date('Y-m-d'));
$isDate=function($v){$d=DateTime::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
if(!$isDate($from)||!$isDate($to)||$from>$to){http_response_code(400);exit('তারিখের সীমা সঠিক নয়।');}
$sql="SELECT a.id,a.account_code,a.account_name,a.account_type,
COALESCE(SUM(CASE WHEN t.status='posted' AND t.transaction_date<:opening_from THEN j.debit ELSE 0 END),0) opening_debit,
COALESCE(SUM(CASE WHEN t.status='posted' AND t.transaction_date<:opening_to THEN j.credit ELSE 0 END),0) opening_credit,
COALESCE(SUM(CASE WHEN t.status='posted' AND t.transaction_date BETWEEN :period_from AND :period_to THEN j.debit ELSE 0 END),0) period_debit,
COALESCE(SUM(CASE WHEN t.status='posted' AND t.transaction_date BETWEEN :period_from2 AND :period_to2 THEN j.credit ELSE 0 END),0) period_credit
FROM personal_finance_accounts a
LEFT JOIN personal_finance_journal_lines j ON j.account_id=a.id AND j.personal_user_id=a.personal_user_id AND j.book_id=a.book_id
LEFT JOIN personal_finance_transactions t ON t.id=j.transaction_id AND t.personal_user_id=j.personal_user_id AND t.book_id=j.book_id
WHERE a.personal_user_id=:uid AND a.book_id=:book AND a.is_active=1
GROUP BY a.id ORDER BY a.account_code";
$s=$pdo->prepare($sql);$s->execute(['opening_from'=>$from,'opening_to'=>$from,'period_from'=>$from,'period_to'=>$to,'period_from2'=>$from,'period_to2'=>$to,'uid'=>$uid,'book'=>$bookId]);$rows=$s->fetchAll();
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>জেনারেল লেজার</title><link rel="stylesheet" href="/assets/css/admin-ui.css"></head><body><main class="container" style="max-width:1100px;margin:24px auto;padding:16px"><nav><a href="/account/finance.php">ড্যাশবোর্ড</a> · <a href="/account/transactions.php">লেনদেন</a> · <a href="/account/reports.php">রিপোর্ট</a> · <a href="/account/export.php">CSV Export</a></nav><h1>জেনারেল লেজার</h1><p>খাতা: <?=personal_finance_h($book['book_name'])?></p><form method="get"><label>শুরু <input type="date" name="from" value="<?=personal_finance_h($from)?>"></label><label>শেষ <input type="date" name="to" value="<?=personal_finance_h($to)?>"></label><button>হিসাব দেখুন</button></form><table style="width:100%;border-collapse:collapse"><thead><tr><th>কোড/হিসাব</th><th>ধরন</th><th align="right">প্রারম্ভিক ডেবিট</th><th align="right">প্রারম্ভিক ক্রেডিট</th><th align="right">সময়কালের ডেবিট</th><th align="right">সময়কালের ক্রেডিট</th><th align="right">সমাপনী ডেবিট</th><th align="right">সমাপনী ক্রেডিট</th></tr></thead><tbody><?php $td=0.0;$tc=0.0;foreach($rows as $r):$od=(float)$r['opening_debit'];$oc=(float)$r['opening_credit'];$pd=(float)$r['period_debit'];$pc=(float)$r['period_credit'];$net=$od-$oc+$pd-$pc;$closeD=max(0,$net);$closeC=max(0,-$net);$td+=$closeD;$tc+=$closeC;?><tr><td><?=personal_finance_h($r['account_code'].' — '.$r['account_name'])?></td><td><?=personal_finance_h($r['account_type'])?></td><td align="right"><?=number_format($od,2)?></td><td align="right"><?=number_format($oc,2)?></td><td align="right"><?=number_format($pd,2)?></td><td align="right"><?=number_format($pc,2)?></td><td align="right"><?=number_format($closeD,2)?></td><td align="right"><?=number_format($closeC,2)?></td></tr><?php endforeach;?></tbody><tfoot><tr><th colspan="6">সমাপনী মোট</th><th align="right"><?=number_format($td,2)?></th><th align="right"><?=number_format($tc,2)?></th></tr></tfoot></table><p>সমাপনী ডেবিট ও ক্রেডিট সমান হলে লেজার ভারসাম্যপূর্ণ।</p></main></body></html>
