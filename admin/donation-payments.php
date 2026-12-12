<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/admin_auth.php';
$user=admin_require_login();$role=(string)$user['role'];$canManage=in_array($role,['super_admin','admin'],true);$canReview=in_array($role,['super_admin','admin','accounts'],true);
if(!$canReview){http_response_code(403);exit('এই বিভাগের অনুমতি নেই।');}
$pdo=admin_pdo();$error='';$success='';
function donation_audit_required(PDO $pdo,int $adminId,string $action,int $entityId):void{
 $q=$pdo->prepare('INSERT INTO audit_logs (admin_user_id,action,entity_type,entity_id,ip_address) VALUES (:admin,:action,:entity,:entity_id,:ip)');
 $q->execute(['admin'=>$adminId,'action'=>$action,'entity'=>'donation_payment_submission','entity_id'=>$entityId,'ip'=>substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
}
$labels=['bkash'=>'বিকাশ','nagad'=>'নগদ'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_verify_csrf())$error='সেশন যাচাই হয়নি। পেজ রিফ্রেশ করুন।';
 else try{
  $action=(string)($_POST['action']??'');
  if($action==='save_channel'){
   if(!$canManage)throw new RuntimeException('শুধু Super Admin/Admin পেমেন্ট নম্বর পরিবর্তন করতে পারবেন।');
   $provider=(string)($_POST['provider']??'');$type=(string)($_POST['account_type']??'personal');$number=trim((string)($_POST['account_number']??''));$instructions=trim((string)($_POST['instructions']??''));$enabled=isset($_POST['enabled'])?1:0;
   if(!in_array($provider,['bkash','nagad'],true)||!in_array($type,['personal','agent'],true)||($enabled&& !preg_match('/^[0-9+ -]{8,20}$/',$number))||mb_strlen($instructions)>500)throw new InvalidArgumentException('পেমেন্ট মাধ্যম, অ্যাকাউন্টের ধরন, সঠিক নম্বর ও নির্দেশনা দিন।');
   $q=$pdo->prepare("INSERT INTO donation_payment_channels(provider,account_type,account_number,instructions,enabled,updated_by) VALUES(:provider,:type,:number,:instructions,:enabled,:admin) ON DUPLICATE KEY UPDATE account_type=VALUES(account_type),account_number=VALUES(account_number),instructions=VALUES(instructions),enabled=VALUES(enabled),updated_by=VALUES(updated_by)");
   $pdo->beginTransaction();
   $q->execute(['provider'=>$provider,'type'=>$type,'number'=>$number?:'DISABLED','instructions'=>$instructions?:null,'enabled'=>$enabled,'admin'=>(int)$user['id']]);
   $audit=$pdo->prepare('INSERT INTO audit_logs (admin_user_id,action,entity_type,entity_id,ip_address) VALUES (:admin,:action,:entity,NULL,:ip)');
   $audit->execute(['admin'=>(int)$user['id'],'action'=>'donation_channel_updated','entity'=>'donation_channel','ip'=>substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
   $pdo->commit();$success='পেমেন্ট মাধ্যমের সেটিংস সংরক্ষণ হয়েছে।';
  }elseif($action==='review'){
   $id=filter_var($_POST['submission_id']??null,FILTER_VALIDATE_INT);$decision=(string)($_POST['decision']??'');$note=trim((string)($_POST['admin_note']??''));
   if(!$id||!in_array($decision,['approve','reject'],true)||mb_strlen($note)>1000)throw new InvalidArgumentException('অনুমোদনের তথ্য সঠিক নয়।');
   $pdo->beginTransaction();
   $q=$pdo->prepare('SELECT * FROM donation_payment_submissions WHERE id=:id FOR UPDATE');$q->execute(['id'=>$id]);$s=$q->fetch();
   if(!$s||$s['status']!=='pending')throw new InvalidArgumentException('এই আবেদনটি আর অপেক্ষমাণ নেই।');
   if($decision==='approve'){
    $receipt='MMF-DON-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
    $purpose=trim((string)($s['purpose']??''));$method=$labels[$s['provider']].' '.($s['account_type']==='agent'?'Agent':'Personal');
    $q=$pdo->prepare('INSERT INTO donations(receipt_no,donor_name,amount,currency,purpose,payment_method,payment_reference,received_at,recorded_by) VALUES(:receipt,:name,:amount,"BDT",:purpose,:method,:reference,NOW(),:admin)');
    $q->execute(['receipt'=>$receipt,'name'=>$s['donor_name'],'amount'=>$s['amount'],'purpose'=>$purpose?:'অনলাইন অনুদান','method'=>$method,'reference'=>$s['transaction_id'],'admin'=>(int)$user['id']]);$donationId=(int)$pdo->lastInsertId();
    $q=$pdo->prepare('INSERT INTO finance_transactions(transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES("income",:category,:amount,:description,CURDATE(),:reference,:admin)');
    $q->execute(['category'=>$purpose?:'সাধারণ মানবিক অনুদান','amount'=>$s['amount'],'description'=>'দাতা: '.$s['donor_name'].'; মাধ্যম: '.$method,'reference'=>$receipt,'admin'=>(int)$user['id']]);
    $q=$pdo->prepare("UPDATE donation_payment_submissions SET status='approved',admin_note=:note,reviewed_by=:admin,reviewed_at=NOW(),donation_id=:donation WHERE id=:id");
    $q->execute(['note'=>$note?:null,'admin'=>(int)$user['id'],'donation'=>$donationId,'id'=>$id]);
    if($q->rowCount()!==1)throw new RuntimeException('পেমেন্টের অবস্থা হালনাগাদ করা যায়নি।');
    $success='পেমেন্ট যাচাই করে অনুমোদন করা হয়েছে। রসিদ: '.$receipt;
   }else{
    $q=$pdo->prepare("UPDATE donation_payment_submissions SET status='rejected',admin_note=:note,reviewed_by=:admin,reviewed_at=NOW() WHERE id=:id");
    $q->execute(['note'=>$note?:'পেমেন্ট যাচাই করা যায়নি।','admin'=>(int)$user['id'],'id'=>$id]);
    if($q->rowCount()!==1)throw new RuntimeException('পেমেন্টের অবস্থা হালনাগাদ করা যায়নি।');
    $success='জমাটি বাতিল করা হয়েছে; আয়-হিসাবে যোগ হয়নি।';
   }
   donation_audit_required($pdo,(int)$user['id'],'donation_submission_'.$decision,(int)$id);
   $pdo->commit();
  }else throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
 }catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
 catch(RuntimeException $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
 catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Donation admin: '.$e->getMessage());$error='কাজটি সম্পন্ন হয়নি। ডেটাবেজ/লেনদেন যাচাই করুন।';}
}
$channels=$pdo->query('SELECT * FROM donation_payment_channels ORDER BY provider')->fetchAll();
$submissions=$pdo->query('SELECT * FROM donation_payment_submissions ORDER BY CASE status WHEN "pending" THEN 0 ELSE 1 END, id DESC LIMIT 150')->fetchAll();
function dpa(string $v):string{return admin_escape($v);}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>মোবাইল পেমেন্ট যাচাই | মাদকমুক্ত ফাউন্ডেশন</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1150px,calc(100% - 28px));margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{color:#fff;float:right}main{padding:24px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:18px;margin:16px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:block;font-weight:650;margin:10px 0 5px}input,select,textarea{width:100%;padding:10px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}button{background:#176344;color:white;border:0;border-radius:8px;padding:10px 15px;font:inherit;font-weight:700;margin-top:12px}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}td,th{text-align:left;padding:9px;border-bottom:1px solid #edf1ec;font-size:13px;vertical-align:top}.msg{padding:11px;background:#eaf7ed;border-radius:8px;margin:10px 0}.err{background:#fff0ec;color:#943d2a}.muted{color:#718078;font-size:13px}.pending{color:#98630b;font-weight:700}.approved{color:#176344;font-weight:700}.rejected{color:#a13f32;font-weight:700}.inline{display:flex;gap:6px;min-width:180px}.inline input{min-width:110px}@media(max-width:650px){.grid{grid-template-columns:1fr}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261209"></head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · মোবাইল পেমেন্ট</strong><a href="dashboard.php">ড্যাশবোর্ড</a></div></header><main class="wrap"><h1>বিকাশ / নগদ অনুদান যাচাই</h1><p class="muted">কোনো API/মার্চেন্ট সংযোগ নেই। নিজের অ্যাকাউন্টে টাকা পাওয়ার বিষয়টি যাচাই করেই অনুমোদন দিন।</p>
<?php if($error):?><div class="msg err"><?=dpa($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=dpa($success)?></div><?php endif;?>
<?php if($canManage):?><section class="panel"><h2>পেমেন্ট নম্বর সেটিংস</h2><p class="muted">সক্রিয় করলে নম্বরটি পাবলিক ডোনেশন পেজে প্রকাশিত হবে। নম্বর ও অ্যাকাউন্টের ধরন ভালোভাবে যাচাই করুন।</p><?php foreach(['bkash'=>'বিকাশ','nagad'=>'নগদ'] as $provider=>$label):$c=null;foreach($channels as $row){if($row['provider']===$provider)$c=$row;}?><form method="post" class="panel"><input type="hidden" name="csrf" value="<?=dpa(admin_csrf_token())?>"><input type="hidden" name="action" value="save_channel"><input type="hidden" name="provider" value="<?=dpa($provider)?>"><h3><?=dpa($label)?></h3><div class="grid"><div><label>অ্যাকাউন্টের ধরন</label><select name="account_type"><option value="personal" <?=($c['account_type']??'personal')==='personal'?'selected':''?>>পারসোনাল</option><option value="agent" <?=($c['account_type']??'')==='agent'?'selected':''?>>এজেন্ট</option></select></div><div><label>অ্যাকাউন্ট নম্বর</label><input name="account_number" maxlength="20" value="<?=dpa((string)($c['account_number']??''))?>" placeholder="01XXXXXXXXX"></div><div><label>দাতার জন্য নির্দেশনা</label><input name="instructions" maxlength="500" value="<?=dpa((string)($c['instructions']??''))?>" placeholder="যেমন: Send Money"></div><div><label><input style="width:auto" type="checkbox" name="enabled" value="1" <?=!empty($c['enabled'])?'checked':''?>> পাবলিক পেজে চালু রাখুন</label></div></div><button type="submit">সেটিংস সংরক্ষণ</button></form><?php endforeach;?></section><?php endif;?>
<section class="panel"><h2>পেমেন্ট জমা ও যাচাই (সর্বশেষ ১৫০টি)</h2><div class="table"><table><thead><tr><th>তারিখ</th><th>দাতা ও নম্বর</th><th>মাধ্যম</th><th>পরিমাণ</th><th>Transaction ID</th><th>অবস্থা / সিদ্ধান্ত</th></tr></thead><tbody><?php foreach($submissions as $s):?><tr><td><?=dpa((string)$s['created_at'])?></td><td><?=dpa($s['donor_name'])?><br><?=dpa($s['donor_phone'])?></td><td><?=dpa($labels[$s['provider']]??$s['provider'])?> · <?= $s['account_type']==='agent'?'এজেন্ট':'পারসোনাল' ?></td><td>৳<?=number_format((float)$s['amount'],2)?></td><td><?=dpa($s['transaction_id'])?></td><td><span class="<?=dpa($s['status'])?>"><?= $s['status']==='pending'?'অপেক্ষমাণ':($s['status']==='approved'?'অনুমোদিত':'বাতিল') ?></span><?php if($s['status']==='pending'):?><form method="post"><input type="hidden" name="csrf" value="<?=dpa(admin_csrf_token())?>"><input type="hidden" name="action" value="review"><input type="hidden" name="submission_id" value="<?=(int)$s['id']?>"><input name="admin_note" maxlength="1000" placeholder="নোট (ঐচ্ছিক)"><div class="inline"><button name="decision" value="approve" type="submit">যাচাই করে অনুমোদন</button><button name="decision" value="reject" type="submit">বাতিল</button></div></form><?php elseif($s['donation_id']):?><br><a href="finance.php">আর্থিক রেকর্ড দেখুন</a><?php endif;?><?php if($s['admin_note']):?><p class="muted"><?=dpa($s['admin_note'])?></p><?php endif;?></td></tr><?php endforeach;?><?php if(!$submissions):?><tr><td colspan="6">এখনো কোনো পেমেন্ট জমা হয়নি।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>