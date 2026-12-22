<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_auth.php';
$user=personal_require_login();$pdo=personal_pdo();$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!personal_verify_csrf()){$error='নিরাপত্তা যাচাই ব্যর্থ হয়েছে।';}
 else{
  $current=(string)($_POST['current_password']??'');$next=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
  $q=$pdo->prepare('SELECT password_hash FROM personal_users WHERE id=:id');$q->execute(['id'=>(int)$user['id']]);$hash=(string)$q->fetchColumn();
  if(!password_verify($current,$hash)){$error='বর্তমান পাসওয়ার্ড সঠিক নয়।';}
  elseif(strlen($next)<12||strlen($next)>4096||!hash_equals($next,$confirm)){$error='নতুন পাসওয়ার্ড কমপক্ষে ১২ অক্ষরের হতে হবে এবং দুইবার একই হতে হবে।';}
  elseif(password_verify($next,$hash)){$error='নতুন পাসওয়ার্ডটি বর্তমান পাসওয়ার্ডের থেকে আলাদা হতে হবে।';}
  else{
   $pdo->beginTransaction();
   $u=$pdo->prepare('UPDATE personal_users SET password_hash=:hash,password_changed_at=NOW() WHERE id=:id');$u->execute(['hash'=>password_hash($next,PASSWORD_DEFAULT),'id'=>(int)$user['id']]);
   $pdo->prepare('UPDATE personal_password_resets SET consumed_at=NOW() WHERE personal_user_id=:id AND consumed_at IS NULL')->execute(['id'=>(int)$user['id']]);
   personal_security_event($pdo,(int)$user['id'],'password_changed','ব্যবহারকারী পাসওয়ার্ড পরিবর্তন করেছেন');$pdo->commit();
   $v=$pdo->prepare('SELECT password_changed_at FROM personal_users WHERE id=:id');$v->execute(['id'=>(int)$user['id']]);$_SESSION['personal_user']['password_changed_at']=(string)$v->fetchColumn();\n   session_regenerate_id(true);$_SESSION['personal_csrf']=bin2hex(random_bytes(32));$message='পাসওয়ার্ড নিরাপদভাবে পরিবর্তন হয়েছে।';
  }
 }
}
$q=$pdo->prepare('SELECT event_type,event_summary,created_at FROM personal_security_events WHERE personal_user_id=:id ORDER BY id DESC LIMIT 20');$q->execute(['id'=>(int)$user['id']]);$events=$q->fetchAll();
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>অ্যাকাউন্ট নিরাপত্তা</title></head><body><main style="max-width:680px;margin:40px auto;padding:24px"><h1>অ্যাকাউন্ট নিরাপত্তা</h1><?php if($error!==''):?><p role="alert"><?=personal_escape($error)?></p><?php endif;?><?php if($message!==''):?><p role="status"><?=personal_escape($message)?></p><?php endif;?><h2>পাসওয়ার্ড পরিবর্তন</h2><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><label>বর্তমান পাসওয়ার্ড<input type="password" name="current_password" autocomplete="current-password" required></label><label>নতুন পাসওয়ার্ড<input type="password" name="new_password" minlength="12" maxlength="4096" autocomplete="new-password" required></label><label>নতুন পাসওয়ার্ড নিশ্চিত করুন<input type="password" name="confirm_password" minlength="12" maxlength="4096" autocomplete="new-password" required></label><button type="submit">পাসওয়ার্ড আপডেট</button></form><h2>সাম্প্রতিক নিরাপত্তা কার্যক্রম</h2><?php if(!$events):?><p>এখনো কোনো নিরাপত্তা কার্যক্রম রেকর্ড নেই।</p><?php else:?><ul><?php foreach($events as $event):?><li><?=personal_escape($event['event_summary'])?> — <?=personal_escape($event['created_at'])?></li><?php endforeach;?></ul><?php endif;?><a href="/account/">অ্যাকাউন্টে ফিরুন</a></main></body></html>
