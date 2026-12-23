<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_auth.php';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!personal_verify_csrf()){$message='নিরাপত্তা যাচাই ব্যর্থ হয়েছে।';}
 else{
  $pdo=personal_pdo(); $email=strtolower(trim((string)($_POST['email']??'')));
  if(!personal_rate_limit_allow($pdo,'account_recovery',5,3600)){$message='অনুরোধের সীমা অতিক্রম হয়েছে। পরে চেষ্টা করুন।';}
  else{
   if(filter_var($email,FILTER_VALIDATE_EMAIL)){
    $q=$pdo->prepare("SELECT id,email,status FROM personal_users WHERE email=:email AND status='active' LIMIT 1");$q->execute(['email'=>$email]);$u=$q->fetch();
    if($u){
     $token=bin2hex(random_bytes(32));$pdo->beginTransaction();
     $pdo->prepare('UPDATE personal_password_resets SET consumed_at=NOW() WHERE personal_user_id=:id AND consumed_at IS NULL')->execute(['id'=>(int)$u['id']]);
     $s=$pdo->prepare('INSERT INTO personal_password_resets (personal_user_id,token_hash,expires_at) VALUES (:id,:hash,DATE_ADD(NOW(),INTERVAL 30 MINUTE))');
     $s->execute(['id'=>(int)$u['id'],'hash'=>hash('sha256',$token)]);$pdo->commit();
     $cfg=is_file(dirname(__DIR__).'/config/personal-account.php')?require dirname(__DIR__).'/config/personal-account.php':[];
     $base=rtrim((string)($cfg['base_url']??''),'/');
     if(preg_match('#^https://[a-z0-9.-]+(?::[0-9]+)?$#i',$base)){
      $url=$base.'/account/reset-password.php?token='.rawurlencode($token);
      if(!personal_send_account_email($email,'মাদকমুক্ত ফাউন্ডেশন — পাসওয়ার্ড রিসেট',"পাসওয়ার্ড পরিবর্তনের অনুরোধ করা হয়েছে। ৩০ মিনিটের মধ্যে এই লিংক ব্যবহার করুন:\n\n".$url."\n\nআপনি অনুরোধ না করলে বার্তাটি উপেক্ষা করুন।")) error_log('Personal password reset email delivery failed for user id='.(int)$u['id']);
     }else error_log('Personal password reset email skipped: HTTPS base_url missing.');
    }
   }
   $message='যদি এই ইমেইলে সক্রিয় অ্যাকাউন্ট থাকে, পাসওয়ার্ড রিসেটের নির্দেশনা পাঠানো হবে।';
  }
 }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>পাসওয়ার্ড পুনরুদ্ধার</title></head><body><main style="max-width:480px;margin:48px auto;padding:24px"><h1>পাসওয়ার্ড পুনরুদ্ধার</h1><p>আপনার অ্যাকাউন্টের ইমেইল লিখুন।</p><?php if($message!==''):?><p role="status"><?=personal_escape($message)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><label>ইমেইল<input type="email" name="email" autocomplete="email" required></label><button type="submit">রিসেট নির্দেশনা পাঠান</button></form><a href="/account/login.php">লগইনে ফিরুন</a></main></body></html>
