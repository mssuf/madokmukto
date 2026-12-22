<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_auth.php';
$user=personal_require_login();$pdo=personal_pdo();$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!personal_verify_csrf()){$message='নিরাপত্তা যাচাই ব্যর্থ হয়েছে।';}
 else{
  $id=(int)($_POST['notification_id']??0);
  if($id>0){$s=$pdo->prepare('UPDATE personal_notifications SET read_at=COALESCE(read_at,NOW()) WHERE id=:id AND personal_user_id=:uid');$s->execute(['id'=>$id,'uid'=>(int)$user['id']]);}
  elseif(isset($_POST['mark_all'])){$s=$pdo->prepare('UPDATE personal_notifications SET read_at=NOW() WHERE personal_user_id=:uid AND read_at IS NULL');$s->execute(['uid'=>(int)$user['id']]);}
 }
}
$s=$pdo->prepare('SELECT id,notification_type,title,message,read_at,created_at FROM personal_notifications WHERE personal_user_id=:id ORDER BY id DESC LIMIT 50');$s->execute(['id'=>(int)$user['id']]);$items=$s->fetchAll();
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>নোটিফিকেশন</title></head><body><main style="max-width:720px;margin:40px auto;padding:24px"><h1>নোটিফিকেশন</h1><?php if($message!==''):?><p role="status"><?=personal_escape($message)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><button type="submit" name="mark_all" value="1">সব নোটিফিকেশন পড়া হয়েছে হিসেবে চিহ্নিত করুন</button></form><?php if(!$items):?><p>এখনো কোনো নোটিফিকেশন নেই।</p><?php else:?><ul><?php foreach($items as $item):?><li><strong><?=personal_escape($item['title'])?></strong> — <?=personal_escape($item['message'])?> <small><?=personal_escape($item['created_at'])?></small><?php if(empty($item['read_at'])):?><form method="post"><input type="hidden" name="csrf" value="<?=personal_escape(personal_csrf_token())?>"><input type="hidden" name="notification_id" value="<?= (int)$item['id'] ?>"><button type="submit">পড়া হয়েছে</button></form><?php else:?><small>পড়া হয়েছে</small><?php endif;?></li><?php endforeach;?></ul><?php endif;?><a href="/account/">অ্যাকাউন্টে ফিরুন</a></main></body></html>
