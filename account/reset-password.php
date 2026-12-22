<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_auth.php';
$message='';$done=false;$token=(string)($_POST['token']??$_GET['token']??'');
$valid=preg_match('/^[a-f0-9]{64}$/',$token)===1;
if($_SERVER['REQUEST_METHOD']==='POST'){
 $password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
 if(!personal_verify_csrf()||!$valid){$message='নিরাপত্তা যাচাই ব্যর্থ অথবা রিসেট লিংক সঠিক নয়।';}
 elseif(strlen($password)<12||strlen($password)>4096||!hash_equals($password,$confirm)){$message='পাসওয়ার্ড কমপক্ষে ১২ অক্ষরের হতে হবে এবং দুইবার একইভাবে লিখতে হবে।';}
 else{
  $pdo=personal_pdo();
  try{$pdo->beginTransaction();
   $q=$pdo->prepare('SELECT id,personal_user_id FROM personal_password_resets WHERE token_hash=:hash AND consumed_at IS NULL AND expires_at>NOW() LIMIT 1 FOR UPDATE');$q->execute(['hash'=>hash('sha256',$token)]);$r=$q->fetch();
   if($r){
    $u=$pdo->prepare("UPDATE personal_users SET password_hash=:hash,password_changed_at=NOW() WHERE id=:id AND status='active'");$u->execute(['hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>(int)$r['personal_user_id']]);
    if($u->rowCount()===1){
     $pdo->prepare('UPDATE personal_password_resets SET consumed_at=NOW() WHERE personal_user_id=:id AND consumed_at IS NULL')->execute(['id'=>(int)$r['personal_user_id']]);
     personal_security_event($pdo,(int)$r['personal_user_id'],'password_reset','পাসওয়ার্ড রিসেট করা হয়েছে');
     $pdo->commit();$done=true;$message='পাসওয়ার্ড পরিবর্তন হয়েছে। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।';
    }else{$pdo->rollBack();$message='রিসেট লিংকটি ব্যবহার করা যাচ্ছে না।';}
   }else{$pdo->rollBack();$message='রিসেট লিংকটি মেয়াদোত্তীর্ণ অথবা ইতোমধ্যে ব্যবহার করা হয়েছে।';}
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Personal password reset failed: '.$e->getMessage());$message='এই মুহূর্তে পাসওয়ার্ড পরিবর্তন করা যাচ্ছে না।';}
 }
}elseif(!$valid){$message='রিসেট লিংকটি সঠিক নয়।';}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title>নতুন পাসওয়ার্ড</title></head><body><main style="max-width:480px;margin:48px auto;padding:24px"><h1>নতুন পাসওয়ার্ড সেট করুন</h1><p role="status"><?=personal_escape($message)?></p><?php if(!$done&&$valid):?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><input type="hidden" name="token" value="<?=personal_escape($token)?>"><label>নতুন পাসওয়ার্ড<input type="password" name="password" minlength="12" maxlength="4096" autocomplete="new-password" required></label><label>পুনরায় পাসওয়ার্ড<input type="password" name="confirm_password" minlength="12" maxlength="4096" autocomplete="new-password" required></label><button type="submit">পাসওয়ার্ড পরিবর্তন</button></form><?php endif;?><a href="/account/login.php">লগইন</a></main></body></html>
