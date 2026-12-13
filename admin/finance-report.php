<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user=admin_require_login();
admin_require_permission($user, 'finance.view');
$pdo=admin_pdo();
header('Cache-Control: private, no-store, max-age=0');header('Pragma: no-cache');header('X-Content-Type-Options: nosniff');
$from=(string)($_GET['from']??date('Y-m-01'));$to=(string)($_GET['to']??date('Y-m-d'));
$valid = function ($d) { if (!is_string($d) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false; $date = DateTime::createFromFormat('!Y-m-d', $d); return $date instanceof DateTime && $date->format('Y-m-d') === $d; };
if(!$valid($from)||!$valid($to)||$from>$to){http_response_code(400);exit('তারিখের পরিসর সঠিক নয়।');}
if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>366){http_response_code(400);exit('একবারে সর্বোচ্চ ৩৬৬ দিনের রিপোর্ট তৈরি করা যাবে।');}
$q=$pdo->prepare("SELECT transaction_type,category,SUM(amount) total,COUNT(*) entries FROM finance_transactions WHERE transaction_date BETWEEN ? AND ? GROUP BY transaction_type,category ORDER BY transaction_type,category");$q->execute([$from,$to]);$rows=$q->fetchAll();
$q=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN transaction_type='income' THEN amount ELSE 0 END),0) income,COALESCE(SUM(CASE WHEN transaction_type='expense' THEN amount ELSE 0 END),0) expense FROM finance_transactions WHERE transaction_date BETWEEN ? AND ?");$q->execute([$from,$to]);$tot=$q->fetch();

// Export aggregate-only data. Never include donor names, receipt numbers or references.
if(isset($_GET['export'])&&$_GET['export']==='csv'){
 if(!headers_sent()){
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename="madokmukto-finance-'.$from.'-'.$to.'.csv"');
  header('X-Content-Type-Options: nosniff');
  header('Cache-Control: private, no-store, max-age=0');
  header('Pragma: no-cache');
 }
 $out=fopen('php://output','w');
 if($out===false){http_response_code(500);exit('রিপোর্ট তৈরি করা যায়নি।');}
 // UTF-8 BOM helps spreadsheet applications recognize Bangla text.
 fwrite($out,chr(239).chr(187).chr(191));
 $csvText=function($value):string{
  $value=(string)$value;
  // Neutralize spreadsheet formulas, including values with leading whitespace.
  if(preg_match('/^[\\x00-\\x20]*[=+\\-@]/',$value))$value="'".$value;
  return $value;
 };
 fputcsv($out,['মাদকমুক্ত ফাউন্ডেশন','আয়-ব্যয়ের সামষ্টিক রিপোর্ট']);
 fputcsv($out,['শুরুর তারিখ',$from,'শেষ তারিখ',$to,'মুদ্রা','BDT']);
 fputcsv($out,[]);
 fputcsv($out,['ধরন','খাত','এন্ট্রি সংখ্যা','মোট পরিমাণ (BDT)']);
 foreach($rows as $row){
  fputcsv($out,[$row['transaction_type']==='income'?'আয়':'ব্যয়',$csvText($row['category']),(int)$row['entries'],number_format((float)$row['total'],2,'.','')]);
 }
 fputcsv($out,[]);
 fputcsv($out,['মোট আয়','', '',number_format((float)$tot['income'],2,'.','')]);
 fputcsv($out,['মোট ব্যয়','', '',number_format((float)$tot['expense'],2,'.','')]);
 fputcsv($out,['নিট স্থিতি','', '',number_format((float)$tot['income']-(float)$tot['expense'],2,'.','')]);
 fclose($out);
 exit;
}
function fe($v):string{return admin_escape((string)$v);}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>আর্থিক রিপোর্ট</title><style>
*{box-sizing:border-box}body{font-family:system-ui,"Noto Sans Bengali",sans-serif;background:#f4f7f2;color:#193a30;margin:0}.wrap{max-width:1000px;width:calc(100% - 30px);margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{float:right;color:#fff}main{padding:24px 0}.panel,.stat{background:#fff;border:1px solid #e1e9df;border-radius:13px;padding:18px;margin-bottom:15px}.filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap}label{display:block}input{padding:10px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}button{padding:10px 15px;border:0;border-radius:8px;background:#176344;color:#fff;font:inherit}.export-link{display:inline-block;padding:10px 15px;border-radius:8px;background:#e4f2e8;color:#145b3c;text-decoration:none;font-weight:650}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.num{font-size:24px;font-weight:800;color:#176344}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:520px}td,th{text-align:left;padding:11px;border-bottom:1px solid #eee}@media print{header,.filters,.noprint{display:none}.panel,.stat{border:0}.wrap{width:100%}}@media(max-width:650px){.stats{grid-template-columns:1fr}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
</head><body class="admin-module-page"><?php admin_render_header($user, 'আর্থিক রিপোর্ট', 'finance-report'); ?><main class="wrap"><h1>আয়-ব্যয়ের প্রতিবেদন</h1><section class="panel noprint"><form class="filters"><div><label>শুরুর তারিখ</label><input type="date" name="from" value="<?=fe($from)?>"></div><div><label>শেষ তারিখ</label><input type="date" name="to" value="<?=fe($to)?>"></div><button>রিপোর্ট দেখুন</button><a class="export-link" href="?from=<?=rawurlencode($from)?>&amp;to=<?=rawurlencode($to)?>&amp;export=csv">CSV এক্সপোর্ট</a><a class="export-link" href="finance-reconciliation.php">অনুদান হিসাব মিল</a><button type="button" onclick="window.print()">প্রিন্ট / PDF</button></form></section><section class="stats"><article class="stat">মোট আয়<div class="num"><?=number_format((float)$tot['income'],2)?> BDT</div></article><article class="stat">মোট ব্যয়<div class="num"><?=number_format((float)$tot['expense'],2)?> BDT</div></article><article class="stat">নিট স্থিতি<div class="num"><?=number_format((float)$tot['income']-(float)$tot['expense'],2)?> BDT</div></article></section><section class="panel"><p>সময়কাল: <?=fe($from)?> থেকে <?=fe($to)?></p><div class="table"><table><thead><tr><th>ধরন</th><th>খাত</th><th>এন্ট্রি</th><th>মোট (BDT)</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=$r['transaction_type']==='income'?'আয়':'ব্যয়'?></td><td><?=fe($r['category'])?></td><td><?=(int)$r['entries']?></td><td><?=number_format((float)$r['total'],2)?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="4">এই সময়সীমায় কোনো লেনদেন নেই।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>