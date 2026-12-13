<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user=admin_require_login();
admin_require_permission($user, 'finance.view');
$pdo=admin_pdo();$error='';$success='';
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
function finance_money($value): string { return number_format((float)$value,2); }
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_verify_csrf()) $error='সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে চেষ্টা করুন।';
 else try{
  $action=(string)($_POST['action']??'');
  // Viewing the finance register does not grant permission to create financial records.
  if (!admin_role_can((string) $user['role'], 'finance.journal.create')) {
   throw new InvalidArgumentException('আয়, ব্যয় বা অনুদান সংরক্ষণের অনুমতি নেই।');
  }
  $amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_FLOAT);
  if($amount===false||$amount<=0||$amount>9999999999.99)throw new InvalidArgumentException('সঠিক পরিমাণ লিখুন।');
  $date=(string)($_POST['transaction_date']??'');
  $dt=DateTime::createFromFormat('!Y-m-d',$date);
  if(!$dt||$dt->format('Y-m-d')!==$date)throw new InvalidArgumentException('তারিখ সঠিক নয়।');
  if($action==='donation'){
   $donor=trim((string)($_POST['donor_name']??''));$purpose=trim((string)($_POST['purpose']??''));$method=trim((string)($_POST['payment_method']??''));
   if(mb_strlen($donor)>180||mb_strlen($purpose)>255||mb_strlen($method)>60)throw new InvalidArgumentException('কোনো তথ্য নির্ধারিত দৈর্ঘ্য অতিক্রম করেছে।');
   $pdo->beginTransaction();
   $receipt='MMF-DON-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
   $q=$pdo->prepare('INSERT INTO donations(receipt_no,donor_name,amount,currency,purpose,payment_method,received_at,recorded_by) VALUES(:receipt,:donor,:amount,"BDT",:purpose,:method,:received,:admin)');
   $q->execute(['receipt'=>$receipt,'donor'=>$donor?:null,'amount'=>$amount,'purpose'=>$purpose?:null,'method'=>$method?:null,'received'=>$date.' 12:00:00','admin'=>(int)$user['id']]);
   $q=$pdo->prepare('INSERT INTO finance_transactions(transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES("income","অনুদান",:amount,:description,:date,:reference,:admin)');
   $q->execute(['amount'=>$amount,'description'=>$purpose?:'অনুদান গ্রহণ','date'=>$date,'reference'=>$receipt,'admin'=>(int)$user['id']]);
   $id=(int)$pdo->lastInsertId();
   // Keep the donation, ledger entry and audit event atomic.
   admin_audit_required($pdo,(int)$user['id'],'donation_recorded','donation',$id);
   $pdo->commit();
   $success='অনুদান সংরক্ষিত হয়েছে। রসিদ নম্বর: '.$receipt;
  }elseif($action==='transaction'){
   $type=(string)($_POST['transaction_type']??'');$category=trim((string)($_POST['category']??''));$description=trim((string)($_POST['description']??''));$reference=trim((string)($_POST['reference_no']??''));
   if(!in_array($type,['income','expense'],true)||$category===''||mb_strlen($category)>120||mb_strlen($description)>5000||mb_strlen($reference)>100)throw new InvalidArgumentException('লেনদেনের তথ্য সঠিকভাবে পূরণ করুন।');
   $pdo->beginTransaction();
   $q=$pdo->prepare('INSERT INTO finance_transactions(transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES(:type,:category,:amount,:description,:date,:reference,:admin)');
   $q->execute(['type'=>$type,'category'=>$category,'amount'=>$amount,'description'=>$description?:null,'date'=>$date,'reference'=>$reference?:null,'admin'=>(int)$user['id']]);
   $id=(int)$pdo->lastInsertId();
   admin_audit_required($pdo,(int)$user['id'],'finance_transaction_recorded','finance_transaction',$id);
   $pdo->commit();
   $success='আয়/ব্যয়ের তথ্য সংরক্ষণ করা হয়েছে।';
  }else throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
 }catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
  catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Finance module: '.$e->getMessage());$error='তথ্য সংরক্ষণ করা যায়নি। ডাটাবেজ পরীক্ষা করুন।';}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') {
 header('Location: finance.php?saved=1');
 exit;
}
if (isset($_GET['saved']) && $_GET['saved'] === '1') {
 $success = 'তথ্য সফলভাবে সংরক্ষণ করা হয়েছে।';
}
$totals=$pdo->query("SELECT COALESCE(SUM(CASE WHEN transaction_type='income' THEN amount ELSE 0 END),0) income_total,COALESCE(SUM(CASE WHEN transaction_type='expense' THEN amount ELSE 0 END),0) expense_total FROM finance_transactions")->fetch();
$donationCount=(int)$pdo->query('SELECT COUNT(*) FROM donations')->fetchColumn();
$donations=$pdo->query('SELECT receipt_no,donor_name,amount,purpose,received_at FROM donations ORDER BY id DESC LIMIT 50')->fetchAll();
$fromFilter=(string)($_GET['from']??date('Y-m-01'));$toFilter=(string)($_GET['to']??date('Y-m-d'));
$validFinanceDate=function($value){if(!is_string($value)||!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$value))return false;$d=DateTime::createFromFormat('!Y-m-d',$value);return $d instanceof DateTime&&$d->format('Y-m-d')===$value;};
if(!$validFinanceDate($fromFilter)||!$validFinanceDate($toFilter)||$fromFilter>$toFilter){http_response_code(400);exit('লেনদেনের তারিখের পরিসর সঠিক নয়।');}
if((new DateTimeImmutable($fromFilter))->diff(new DateTimeImmutable($toFilter))->days>366){http_response_code(400);exit('একবারে সর্বোচ্চ ৩৬৬ দিনের লেনদেন দেখানো যাবে।');}
$typeFilter=(string)($_GET['type']??'all');if(!in_array($typeFilter,['all','income','expense'],true))$typeFilter='all';
$categoryFilter=trim((string)($_GET['category']??''));if(mb_strlen($categoryFilter)>120)$categoryFilter=mb_substr($categoryFilter,0,120);
$page=max(1,(int)($_GET['page']??1));$perPage=25;
$where='transaction_date BETWEEN :from_date AND :to_date';$params=['from_date'=>$fromFilter,'to_date'=>$toFilter];
if($typeFilter!=='all'){$where.=' AND transaction_type=:type';$params['type']=$typeFilter;}
if($categoryFilter!==''){$where.=' AND category LIKE :category';$params['category']='%'.$categoryFilter.'%';}
$countQuery=$pdo->prepare('SELECT COUNT(*) FROM finance_transactions WHERE '.$where);$countQuery->execute($params);
$transactionCount=(int)$countQuery->fetchColumn();$pageCount=max(1,(int)ceil($transactionCount/$perPage));$page=min($page,$pageCount);$offset=($page-1)*$perPage;
$listQuery=$pdo->prepare('SELECT transaction_type,category,amount,description,transaction_date,reference_no FROM finance_transactions WHERE '.$where.' ORDER BY transaction_date DESC,id DESC LIMIT '.$perPage.' OFFSET '.$offset);$listQuery->execute($params);$transactions=$listQuery->fetchAll();
$rangeTotalsQuery=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN transaction_type='income' THEN amount ELSE 0 END),0) income_total,COALESCE(SUM(CASE WHEN transaction_type='expense' THEN amount ELSE 0 END),0) expense_total FROM finance_transactions WHERE ".$where);$rangeTotalsQuery->execute($params);$rangeTotals=$rangeTotalsQuery->fetch();
$paginationQuery=['from'=>$fromFilter,'to'=>$toFilter,'type'=>$typeFilter,'category'=>$categoryFilter];
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>আর্থিক ব্যবস্থাপনা | মাদকমুক্ত ফাউন্ডেশন</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1120px,calc(100% - 30px));margin:auto}header{background:#103b31;color:white;padding:16px}header a{color:white;float:right}main{padding:25px 0}.panel,.stat{background:white;border:1px solid #e1e9df;border-radius:14px;padding:19px;margin-bottom:17px}.stats,.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.stat small{color:#718078}.num{font-size:25px;font-weight:800;margin-top:5px;color:#176344}label{display:block;font-weight:650;margin:12px 0 6px}input,select,textarea{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}textarea{min-height:75px}button{background:#176344;color:white;border:0;border-radius:9px;padding:11px 16px;font:inherit;font-weight:700;margin-top:14px}.msg{padding:11px;border-radius:8px;background:#eaf7ed;margin:10px 0;overflow-wrap:anywhere}.err{background:#fff0ec;color:#943d2a}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:650px}td,th{text-align:left;padding:10px;border-bottom:1px solid #eee;font-size:14px}.muted{color:#758078;font-size:13px}@media(max-width:650px){.grid,.stats{grid-template-columns:1fr}.panel{padding:14px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
</head><body class="admin-module-page"><?php admin_render_header($user, 'আর্থিক ব্যবস্থাপনা', 'finance'); ?><main class="wrap"><h1>অনুদান, আয়-ব্যয় ও হিসাব</h1><p><a href="finance-report.php">আর্থিক রিপোর্ট</a> · <a href="finance-reconciliation.php">অনুদান হিসাব মিল</a> · <a href="finance-adjustments.php">হিসাব সংশোধন ও অনুমোদন</a> · <a href="dashboard.php">ড্যাশবোর্ড</a></p>
<?php if($error):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=admin_escape($success)?></div><?php endif;?>
<section class="stats"><article class="stat"><small>সর্বমোট আয় (BDT)</small><div class="num"><?=finance_money($totals['income_total'])?></div></article><article class="stat"><small>সর্বমোট ব্যয় (BDT)</small><div class="num"><?=finance_money($totals['expense_total'])?></div></article><article class="stat"><small>বর্তমান হিসাবি স্থিতি (BDT)</small><div class="num"><?=finance_money((float)$totals['income_total']-(float)$totals['expense_total'])?></div></article><article class="stat"><small>মোট অনুদান রেকর্ড</small><div class="num"><?=number_format($donationCount)?></div></article></section>
<section class="panel"><h2>অনুদান গ্রহণ ও রসিদ নম্বর</h2><p class="muted">অনুদান সংরক্ষণ করলে একই সঙ্গে আয় হিসেবে হিসাবভুক্ত হবে।</p><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="donation"><div class="grid"><div><label>দাতার নাম</label><input name="donor_name" maxlength="180"></div><div><label>পরিমাণ (BDT) *</label><input name="amount" type="number" min="0.01" max="9999999999.99" step="0.01" required></div><div><label>অনুদানের উদ্দেশ্য</label><input name="purpose" maxlength="255"></div><div><label>পেমেন্ট পদ্ধতি</label><select name="payment_method"><option value="">নির্বাচন করুন</option><option>নগদ</option><option>ব্যাংক</option><option>মোবাইল ব্যাংকিং</option><option>অন্যান্য</option></select></div><div><label>গ্রহণের তারিখ *</label><input name="transaction_date" type="date" value="<?=date('Y-m-d')?>" required></div></div><button>অনুদান সংরক্ষণ ও রসিদ তৈরি</button></form></section>
<section class="panel"><h2>অন্যান্য আয় / ব্যয়</h2><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="transaction"><div class="grid"><div><label>লেনদেনের ধরন *</label><select name="transaction_type" required><option value="income">আয়</option><option value="expense">ব্যয়</option></select></div><div><label>খাত *</label><input name="category" maxlength="120" required></div><div><label>পরিমাণ (BDT) *</label><input name="amount" type="number" min="0.01" step="0.01" required></div><div><label>তারিখ *</label><input name="transaction_date" type="date" value="<?=date('Y-m-d')?>" required></div><div><label>রেফারেন্স নম্বর</label><input name="reference_no" maxlength="100"></div></div><label>বিবরণ</label><textarea name="description" maxlength="5000"></textarea><button>লেনদেন সংরক্ষণ</button></form></section>
<section class="panel"><h2>সাম্প্রতিক অনুদান</h2><div class="table"><table><thead><tr><th>রসিদ</th><th>দাতা</th><th>পরিমাণ</th><th>উদ্দেশ্য</th><th>তারিখ</th><th>রসিদ</th></tr></thead><tbody><?php foreach($donations as $row):?><tr><td><?=admin_escape((string)$row['receipt_no'])?></td><td><?=admin_escape((string)($row['donor_name']??'—'))?></td><td><?=finance_money($row['amount'])?></td><td><?=admin_escape((string)($row['purpose']??'—'))?></td><td><?=admin_escape((string)$row['received_at'])?></td><td><a target="_blank" rel="noopener" href="receipt.php?no=<?=rawurlencode((string)$row['receipt_no'])?>">রসিদ প্রিন্ট</a></td></tr><?php endforeach;?><?php if(!$donations):?><tr><td colspan="6">এখনো অনুদান রেকর্ড নেই।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>লেনদেন রেজিস্টার</h2>
<form method="get" class="grid" style="margin-bottom:16px">
<div><label>শুরুর তারিখ</label><input name="from" type="date" value="<?=admin_escape($fromFilter)?>" required></div>
<div><label>শেষ তারিখ</label><input name="to" type="date" value="<?=admin_escape($toFilter)?>" required></div>
<div><label>লেনদেনের ধরন</label><select name="type"><option value="all" <?=$typeFilter==='all'?'selected':''?>>সব</option><option value="income" <?=$typeFilter==='income'?'selected':''?>>আয়</option><option value="expense" <?=$typeFilter==='expense'?'selected':''?>>ব্যয়</option></select></div>
<div><label>খাত অনুসন্ধান</label><input name="category" maxlength="120" value="<?=admin_escape($categoryFilter)?>" placeholder="খাতের নাম"></div>
<div><button type="submit">ফিল্টার প্রয়োগ</button> <a href="finance.php">রিসেট</a></div>
</form>
<p class="muted">নির্বাচিত সময়ে আয়: <?=finance_money($rangeTotals['income_total'])?> BDT · ব্যয়: <?=finance_money($rangeTotals['expense_total'])?> BDT · প্রদর্শিত <?=count($transactions)?> / <?=number_format($transactionCount)?>টি · প্রতি পৃষ্ঠায় ২৫টি</p>
<div class="table"><table><thead><tr><th>ধরন</th><th>খাত</th><th>পরিমাণ</th><th>বিবরণ</th><th>তারিখ</th><th>রেফারেন্স</th></tr></thead><tbody><?php foreach($transactions as $row):?><tr><td><?= $row['transaction_type']==='income'?'আয়':'ব্যয়'?></td><td><?=admin_escape((string)$row['category'])?></td><td><?=finance_money($row['amount'])?></td><td><?=admin_escape((string)($row['description']??'—'))?></td><td><?=admin_escape((string)$row['transaction_date'])?></td><td><?=admin_escape((string)($row['reference_no']??'—'))?></td></tr><?php endforeach;?><?php if(!$transactions):?><tr><td colspan="6">এই ফিল্টারে কোনো লেনদেন পাওয়া যায়নি।</td></tr><?php endif;?></tbody></table></div>
<?php if($pageCount>1):?><nav aria-label="লেনদেনের পৃষ্ঠা" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:14px">
<?php if($page>1):?><a href="?<?=admin_escape(http_build_query($paginationQuery+['page'=>$page-1]))?>">← আগের পৃষ্ঠা</a><?php endif;?>
<span>পৃষ্ঠা <?=number_format($page)?> / <?=number_format($pageCount)?></span>
<?php if($page<$pageCount):?><a href="?<?=admin_escape(http_build_query($paginationQuery+['page'=>$page+1]))?>">পরের পৃষ্ঠা →</a><?php endif;?>
</nav><?php endif;?></section>
<p class="muted">এটি প্রাথমিক হিসাব রেজিস্টার; স্বাক্ষরযুক্ত/প্রিন্টযোগ্য রসিদ, মাসিক রিপোর্ট, সংশোধন অনুমোদন ও হিসাব নিরীক্ষা পরবর্তী ধাপে যুক্ত হবে।</p></main></body></html>