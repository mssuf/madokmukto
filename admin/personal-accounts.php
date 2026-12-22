<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/admin_auth.php';
$admin=admin_require_login();
admin_require_permission($admin,'admin_users.manage');
$pdo=admin_pdo();$error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_verify_csrf()){$error='সেশন যাচাই ব্যর্থ হয়েছে।';}
 else{
  $action=(string)($_POST['action']??'');$userId=(int)($_POST['user_id']??0);
  try{
   if($userId<1)throw new RuntimeException('অ্যাকাউন্ট নির্বাচন করুন।');
   $q=$pdo->prepare('SELECT id,status,email,email_verified_at FROM personal_users WHERE id=:id LIMIT 1');$q->execute(['id'=>$userId]);$target=$q->fetch();
   if(!$target)throw new RuntimeException('অ্যাকাউন্ট পাওয়া যায়নি।');
   if($action==='set_status'){
    $status=(string)($_POST['status']??'');
    if(!in_array($status,['active','suspended'],true))throw new RuntimeException('অবস্থা সঠিক নয়।');\n    if($status==='active'&&empty($target['email_verified_at']))throw new RuntimeException('ইমেইল যাচাই না হওয়া পর্যন্ত অ্যাকাউন্ট সক্রিয় করা যাবে না।');
    $stmt=$pdo->prepare('UPDATE personal_users SET status=:status WHERE id=:id');$stmt->execute(['status'=>$status,'id'=>$userId]);
    admin_audit_required($pdo,(int)$admin['id'],'personal_account_status_changed','personal_user',$userId);
    $success='অ্যাকাউন্টের অবস্থা আপডেট হয়েছে।';
   }elseif($action==='notify'){
    $title=trim((string)($_POST['title']??''));$message=trim((string)($_POST['message']??''));
    if($title===''||preg_match_all('/./us',$title,$titleChars)===false||count($titleChars[0])>160||$message===''||preg_match_all('/./us',$message,$messageChars)===false||count($messageChars[0])>1000)throw new RuntimeException('নোটিফিকেশনের শিরোনাম বা বার্তা সঠিক নয়।');
    $stmt=$pdo->prepare("INSERT INTO personal_notifications (personal_user_id,notification_type,title,message) VALUES (:id,'admin_message',:title,:message)");
    $stmt->execute(['id'=>$userId,'title'=>$title,'message'=>$message]);
    admin_audit_required($pdo,(int)$admin['id'],'personal_account_notification_sent','personal_user',$userId);
    $success='ব্যবহারকারীকে নোটিফিকেশন পাঠানো হয়েছে।';
   }else throw new RuntimeException('অনুরোধটি সঠিক নয়।');
  }catch(Throwable $e){$error=$e instanceof RuntimeException?$e->getMessage():'অ্যাকাউন্ট আপডেট করা যায়নি।';if(!($e instanceof RuntimeException))error_log('Admin personal account action failed: '.$e->getMessage());}
 }
}
$search=trim((string)($_GET['q']??''));$status=(string)($_GET['status']??'');
$sql='SELECT id,display_name,email,phone,status,email_verified_at,last_login_at,created_at FROM personal_users WHERE 1=1';$params=[];
if($search!==''){$sql.=' AND (display_name LIKE :q OR email LIKE :q)';$params['q']='%'.$search.'%';}
if(in_array($status,['pending','active','suspended'],true)){$sql.=' AND status=:status';$params['status']=$status;}
$sql.=' ORDER BY id DESC LIMIT 100';$stmt=$pdo->prepare($sql);$stmt->execute($params);$users=$stmt->fetchAll();
function personal_admin_escape(string $value):string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Personal Accounts Management | Admin</title><link rel="stylesheet" href="/assets/css/admin-ui.css"></head><body><main class="container" style="max-width:1200px;margin:32px auto;padding:24px"><h1>ব্যক্তিগত অ্যাকাউন্ট ব্যবস্থাপনা</h1><p>এই বিভাগটি Super Admin অনুমতিসাপেক্ষ।</p><?php if($error!==''):?><p role="alert"><?=personal_admin_escape($error)?></p><?php endif;?><?php if($success!==''):?><p role="status"><?=personal_admin_escape($success)?></p><?php endif;?><form method="get"><label>নাম বা ইমেইল<input name="q" value="<?=personal_admin_escape($search)?>"></label><label>অবস্থা<select name="status"><option value="">সব</option><?php foreach(['pending'=>'অপেক্ষমাণ','active'=>'সক্রিয়','suspended'=>'স্থগিত'] as $key=>$label):?><option value="<?=$key?>" <?=$status===$key?'selected':''?>><?=$label?></option><?php endforeach;?></select></label><button type="submit">খুঁজুন</button></form><p>সর্বোচ্চ ১০০টি সাম্প্রতিক ফলাফল দেখানো হচ্ছে।</p><table><thead><tr><th>ID</th><th>নাম / ইমেইল</th><th>ফোন</th><th>অবস্থা</th><th>যাচাই / লগইন</th><th>ব্যবস্থা</th></tr></thead><tbody><?php foreach($users as $row):?><tr><td><?= (int)$row['id']?></td><td><?=personal_admin_escape($row['display_name'])?><br><?=personal_admin_escape($row['email'])?></td><td><?=personal_admin_escape((string)($row['phone']??''))?></td><td><?=personal_admin_escape($row['status'])?></td><td><?=personal_admin_escape((string)($row['email_verified_at']??'—'))?><br><?=personal_admin_escape((string)($row['last_login_at']??'—'))?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$row['id']?>"><input type="hidden" name="action" value="set_status"><select name="status"><option value="active">সক্রিয়</option><option value="suspended">স্থগিত</option></select><button type="submit">অবস্থা সংরক্ষণ</button></form><details><summary>নোটিফিকেশন পাঠান</summary><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$row['id']?>"><input type="hidden" name="action" value="notify"><label>শিরোনাম<input name="title" maxlength="160" required></label><label>বার্তা<textarea name="message" maxlength="1000" required></textarea></label><button type="submit">পাঠান</button></form></details></td></tr><?php endforeach;?></tbody></table><p><a href="/admin/index.php?page=dashboard">Admin Dashboard</a></p></main></body></html>
