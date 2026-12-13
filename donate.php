<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
session_start();
if (empty($_SESSION['public_csrf'])) $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
function de(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$error=''; $success='';
$channels=[];
$purposeOptions=[
 'general'=>'সাধারণ মানবিক অনুদান',
 'winter_relief'=>'শীতার্ত সহায়তা তহবিল',
 'medical'=>'চিকিৎসা সহায়তা তহবিল',
 'education'=>'শিক্ষা সহায়তা তহবিল',
 'poor_relief'=>'হতদরিদ্র সহায়তা তহবিল',
 'festival'=>'উৎসব সহায়তা তহবিল',
 'cleanliness'=>'পরিচ্ছন্নতা তহবিল'
];
try {
 $pdo=require __DIR__.'/includes/db.php';
 require_once __DIR__.'/includes/public_rate_limit.php';
 try { $campaignRows=$pdo->query("SELECT slug,title_bn FROM campaigns WHERE campaign_type='fund' AND status='active' AND (starts_on IS NULL OR starts_on<=CURDATE()) AND (ends_on IS NULL OR ends_on>=CURDATE()) ORDER BY sort_order ASC,id DESC")->fetchAll(); foreach($campaignRows as $campaignRow){$purposeOptions['campaign-'.(string)$campaignRow['slug']]=(string)$campaignRow['title_bn'];} } catch(Throwable $ignored) {}
 $channels=$pdo->query("SELECT provider,account_type,account_number,instructions FROM donation_payment_channels WHERE enabled=1 ORDER BY provider")->fetchAll();
} catch(Throwable $e) { error_log('Donation channel load: '.$e->getMessage()); }
if($_SERVER['REQUEST_METHOD']==='POST'){
 $token=(string)($_POST['csrf']??'');
 if($token===''||!hash_equals((string)$_SESSION['public_csrf'],$token)) $error='নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করুন।';
 elseif(trim((string)($_POST['website']??''))!=='') $error='অনুরোধটি গ্রহণ করা যায়নি।';
 elseif(!empty($_SESSION['donation_sent_at'])&&time()-(int)$_SESSION['donation_sent_at']<45) $error='নিরাপত্তার জন্য ৪৫ সেকেন্ড পর আবার চেষ্টা করুন।';
 else try {
  $pdo=require __DIR__.'/includes/db.php';
  require_once __DIR__.'/includes/public_rate_limit.php';
  if (!public_rate_limit_allow($pdo, 'donation', 15, 600)) throw new InvalidArgumentException('এই নেটওয়ার্ক থেকে সাময়িকভাবে অনেক অনুদান আবেদন জমা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
  $provider=(string)($_POST['provider']??'');$name=trim((string)($_POST['donor_name']??''));$phone=trim((string)($_POST['donor_phone']??''));$amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_FLOAT);$purposeKey=trim((string)($_POST['purpose']??'general'));$purpose=$purposeOptions[$purposeKey]??'';$txid=trim((string)($_POST['transaction_id']??''));
  if(!in_array($provider,['bkash','nagad'],true)||$name===''||mb_strlen($name)>180||!preg_match('/^[0-9+ -]{8,20}$/',$phone)||$amount===false||$amount<1||$amount>9999999999.99||$txid===''||!preg_match('/^[A-Za-z0-9-]{5,100}$/',$txid)||$purpose==='') throw new InvalidArgumentException('নাম, মোবাইল, পেমেন্ট পদ্ধতি, পরিমাণ ও সঠিক Transaction ID দিন।');
  $q=$pdo->prepare("SELECT account_type FROM donation_payment_channels WHERE provider=:provider AND enabled=1 LIMIT 1");$q->execute(['provider'=>$provider]);$channel=$q->fetch();
  if(!$channel) throw new InvalidArgumentException('এই পেমেন্ট পদ্ধতি বর্তমানে চালু নেই।');
  $q=$pdo->prepare("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id) VALUES(:name,:phone,:amount,:purpose,:provider,:type,:txid)");
  $q->execute(['name'=>$name,'phone'=>$phone,'amount'=>$amount,'purpose'=>$purpose?:null,'provider'=>$provider,'type'=>$channel['account_type'],'txid'=>$txid]);
  $_SESSION['donation_sent_at']=time();$_SESSION['public_csrf']=bin2hex(random_bytes(32));
  $success='আপনার পেমেন্ট তথ্য জমা হয়েছে। টাকা অ্যাকাউন্টে যাচাই না হওয়া পর্যন্ত এটি Pending থাকবে। যাচাই শেষে রসিদ/অনুমোদনের তথ্য দেওয়া হবে।';
 } catch(InvalidArgumentException $e){$error=$e->getMessage();}
 catch(PDOException $e){if((string)$e->getCode()==='23000')$error='এই Transaction ID আগে জমা হয়েছে।';else{error_log('Donation submission: '.$e->getMessage());$error='তথ্য জমা করা যায়নি। পরে আবার চেষ্টা করুন।';}}
 catch(Throwable $e){error_log('Donation submission: '.$e->getMessage());$error='তথ্য জমা করা যায়নি। পরে আবার চেষ্টা করুন।';}
}
$providerNames=['bkash'=>'বিকাশ','nagad'=>'নগদ'];
$requestedPurpose=(string)($_POST['purpose']??$_GET['purpose']??'general');
$selectedPurpose=array_key_exists($requestedPurpose,$purposeOptions)?$requestedPurpose:'general';
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="google-site-verification" content="rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="index,follow"><meta name="description" content="মাদকমুক্ত ফাউন্ডেশনের শিক্ষা, যুব উন্নয়ন, ক্রীড়া ও সামাজিক কল্যাণমূলক উদ্যোগে সহযোগিতা করুন।"><link rel="canonical" href="https://madokmuktofoundation.com/donate.php"><meta property="og:type" content="website"><meta property="og:site_name" content="Madokmukto Foundation"><meta property="og:title" content="অনুদান | মাদকমুক্ত ফাউন্ডেশন"><meta property="og:description" content="মাদকমুক্ত ফাউন্ডেশনের শিক্ষা, যুব উন্নয়ন, ক্রীড়া ও সামাজিক কল্যাণমূলক উদ্যোগে সহযোগিতা করুন।"><meta property="og:url" content="https://madokmuktofoundation.com/donate.php"><meta name="twitter:card" content="summary"><title>অনুদান | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2"><link rel="stylesheet" href="assets/css/layout-fix.css?v=20261209"><style>
.donate{max-width:900px;margin:45px auto;padding:0 18px}.panel{background:#fff;border:1px solid #e2eae1;border-radius:16px;padding:clamp(18px,4vw,32px);margin:18px 0}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.panel label{display:block;font-weight:650;margin:12px 0 6px}.panel input,.panel select,.panel textarea{width:100%;padding:12px;border:1px solid #d5e0d5;border-radius:9px;font:inherit}.panel button{margin-top:18px;background:#176344;color:#fff;border:0;border-radius:9px;padding:12px 20px;font:inherit;font-weight:700}.channel{padding:14px;background:#f3f7ef;border-radius:10px;margin:10px 0;overflow-wrap:anywhere}.notice{padding:13px;border-radius:9px;margin:12px 0}.ok{background:#eaf7ed;color:#205b32}.bad{background:#fff0ec;color:#943d2a}.hp{position:absolute;left:-10000px}.muted{color:#68786e;font-size:14px;line-height:1.7}@media(max-width:600px){.grid{grid-template-columns:1fr}}
</style><link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"><link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2"><link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2"></head><body><header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.php"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · EST. 2015</small></span></a><a class="nav-cta" href="index.php">হোমপেজ</a></div></header><main class="donate"><p><a href="index.php">← হোমপেজ</a></p><h1>সহযোগিতা ও অনুদান</h1><p>ফাউন্ডেশনের সামাজিক, শিক্ষা, ক্রীড়া ও মানবিক কার্যক্রমে স্বেচ্ছায় সহযোগিতা করতে পারেন।</p>
<?php if($success!==''):?><div class="notice ok"><?=de($success)?></div><?php endif;?><?php if($error!==''):?><div class="notice bad"><?=de($error)?></div><?php endif;?>
<section class="panel"><h2>পেমেন্ট নম্বর ও নির্দেশনা</h2>
<?php if(!$channels):?><p class="muted">অনলাইন পেমেন্ট সাময়িকভাবে চালু নেই। অনুদান দেওয়ার আগে ফাউন্ডেশনের সঙ্গে যোগাযোগ করুন।</p><?php else: foreach($channels as $c):?><div class="channel"><strong><?=de($providerNames[$c['provider']]??$c['provider'])?> · <?= $c['account_type']==='agent'?'এজেন্ট':'পারসোনাল' ?></strong><br><strong><?=de($c['account_number'])?></strong><?php if($c['instructions']):?><p><?=de($c['instructions'])?></p><?php endif;?></div><?php endforeach;?><p class="muted">উপরের নম্বরে নির্দেশনা অনুযায়ী নিজে টাকা পাঠান। তারপর নিচে Transaction ID-সহ তথ্য জমা দিন। টাকা পাওয়ার বিষয়টি অ্যাডমিন যাচাই না করা পর্যন্ত পেমেন্ট নিশ্চিত নয়। PIN, OTP বা পাসওয়ার্ড কখনো দেবেন না।</p><?php endif;?></section>
<?php if($channels):?><section class="panel"><h2>পেমেন্টের তথ্য জমা দিন</h2><form method="post"><input type="hidden" name="csrf" value="<?=de((string)$_SESSION['public_csrf'])?>"><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div><div class="grid"><div><label for="donor_name">আপনার নাম *</label><input id="donor_name" name="donor_name" maxlength="180" required></div><div><label for="donor_phone">যে নম্বর থেকে টাকা পাঠিয়েছেন *</label><input id="donor_phone" name="donor_phone" maxlength="20" inputmode="tel" required></div><div><label for="provider">পেমেন্ট মাধ্যম *</label><select id="provider" name="provider" required><?php foreach($channels as $c):?><option value="<?=de($c['provider'])?>"><?=de($providerNames[$c['provider']]??$c['provider'])?> (<?= $c['account_type']==='agent'?'এজেন্ট':'পারসোনাল' ?>)</option><?php endforeach;?></select></div><div><label for="amount">টাকার পরিমাণ (৳) *</label><input id="amount" name="amount" type="number" min="1" max="9999999999.99" step="0.01" required></div><div><label for="transaction_id">Transaction ID *</label><input id="transaction_id" name="transaction_id" maxlength="100" required></div><div><label for="purpose">অনুদানের উদ্দেশ্য</label><select id="purpose" name="purpose"><?php foreach($purposeOptions as $key=>$label):?><option value="<?=de($key)?>" <?=$selectedPurpose===$key?'selected':''?>><?=de($label)?></option><?php endforeach;?></select></div></div><button type="submit">পেমেন্ট তথ্য জমা দিন</button></form></section><?php endif;?>
<section class="panel"><h2>যাচাই ও রসিদ</h2><p class="muted">প্রতিটি জমা অ্যাডমিন হাতে যাচাই করবেন। অনুমোদিত হলেই অনুদান ফাউন্ডেশনের আয়-হিসাবে যুক্ত হবে এবং রসিদ নম্বর তৈরি হবে। ভুল বা যাচাই করা যায়নি এমন জমা বাতিল করা হবে।</p><p><a href="contact.php">প্রশ্ন থাকলে যোগাযোগ করুন</a></p></section></main><footer class="site-footer"><div class="container footer-bottom"><p>© <?=date('Y')?> মাদকমুক্ত ফাউন্ডেশন</p><a href="privacy.php">গোপনীয়তা নীতি</a></div></footer></body></html>