<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/media_gallery.php';
$user=admin_require_login();
admin_require_permission($user, 'content.manage');
$pdo=admin_pdo();$error='';$success='';$deleteAfterCommit=null;$uploadedFilePath=null;
// Self-heal older installations: create the gallery table if the base schema
// or migration 002 has not yet been applied. This is safe on existing tables.
try {
 $pdo->exec("CREATE TABLE IF NOT EXISTS media_gallery (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title_bn VARCHAR(255) NOT NULL,
  title_en VARCHAR(255) NULL,
  file_path VARCHAR(500) NOT NULL,
  alt_text VARCHAR(255) NULL,
  media_type ENUM('image') NOT NULL DEFAULT 'image',
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  uploaded_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gallery_status_date (status, created_at),
  CONSTRAINT fk_gallery_admin FOREIGN KEY (uploaded_by) REFERENCES admin_users(id) ON DELETE SET NULL
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $schemaError) {
 error_log('Gallery schema check: '.$schemaError->getMessage());
}
$uploadDir=dirname(__DIR__).'/uploads/gallery';
$publicBase='../uploads/gallery/';
if(!is_dir($uploadDir)&&!mkdir($uploadDir,0755,true)&&!is_dir($uploadDir)){http_response_code(500);exit('আপলোড ফোল্ডার তৈরি করা যায়নি।');}
if(!file_exists($uploadDir.'/.htaccess')){@file_put_contents($uploadDir.'/.htaccess',"Options -Indexes\n<FilesMatch \"\\.(php[0-9]?|phtml|phar|cgi|pl)$\">\nRequire all denied\n</FilesMatch>\n");}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_verify_csrf())$error='সেশন যাচাই হয়নি।';
 else try{
  $pdo->beginTransaction();
  $action=(string)($_POST['action']??'upload');$id=(int)($_POST['id']??0);
  if($action==='status'){
   $status=(string)($_POST['status']??'');
   if($id<1||!in_array($status,['draft','published','archived'],true))throw new InvalidArgumentException('ছবি বা অবস্থা সঠিক নয়।');
   if(madokmukto_media_lifecycle_ready($pdo)){
    $exists=$pdo->prepare('SELECT id FROM media_gallery WHERE id=? AND NOT EXISTS (SELECT 1 FROM media_gallery_trash t WHERE t.media_id=media_gallery.id)');
    $exists->execute([$id]);if(!$exists->fetchColumn())throw new InvalidArgumentException('ছবিটি পাওয়া যায়নি অথবা ট্র্যাশে আছে।');
   }
   $q=$pdo->prepare('UPDATE media_gallery SET status=? WHERE id=?');$q->execute([$status,$id]);
   if(madokmukto_media_lifecycle_ready($pdo))madokmukto_media_sync_homepage_usage($pdo,$id,$status);
   admin_audit_required($pdo,(int)$user['id'],'gallery_status_changed','media_gallery',$id);$success='গ্যালারির অবস্থা আপডেট হয়েছে।';
  }elseif($action==='edit'){
   if($id<1)throw new InvalidArgumentException('ছবি নির্বাচন সঠিক নয়।');
   $title=trim((string)($_POST['title_bn']??''));$en=trim((string)($_POST['title_en']??''));$alt=trim((string)($_POST['alt_text']??''));
   if($title===''||madokmukto_media_text_length($title)>255||madokmukto_media_text_length($en)>255||madokmukto_media_text_length($alt)>255)throw new InvalidArgumentException('শিরোনাম বা বিকল্প লেখা সঠিক নয়।');
   if(madokmukto_media_lifecycle_ready($pdo)){
    $exists=$pdo->prepare('SELECT id FROM media_gallery WHERE id=? AND NOT EXISTS (SELECT 1 FROM media_gallery_trash t WHERE t.media_id=media_gallery.id)');
   }else{$exists=$pdo->prepare('SELECT id FROM media_gallery WHERE id=?');}
   $exists->execute([$id]);if(!$exists->fetchColumn())throw new InvalidArgumentException('ছবিটি পাওয়া যায়নি অথবা ট্র্যাশে আছে।');
   $q=$pdo->prepare('UPDATE media_gallery SET title_bn=?,title_en=?,alt_text=? WHERE id=?');
   $q->execute([$title,$en!==''?$en:null,$alt!==''?$alt:$title,$id]);
   admin_audit_required($pdo,(int)$user['id'],'gallery_metadata_updated','media_gallery',$id);$success='ছবির তথ্য আপডেট হয়েছে।';
  }elseif($action==='trash'||$action==='delete'){
   if($id<1)throw new InvalidArgumentException('ছবি নির্বাচন সঠিক নয়।');
   madokmukto_media_trash($pdo,$id,(int)$user['id']);
   admin_audit_required($pdo,(int)$user['id'],'gallery_image_trashed','media_gallery',$id);
   $success='ছবিটি ট্র্যাশে পাঠানো হয়েছে। মূল ফাইল সংরক্ষিত আছে।';
  }elseif($action==='restore'){
   if($id<1)throw new InvalidArgumentException('ছবি নির্বাচন সঠিক নয়।');
   madokmukto_media_restore($pdo,$id);
   admin_audit_required($pdo,(int)$user['id'],'gallery_image_restored','media_gallery',$id);
   $success='ছবিটি পুনরুদ্ধার হয়েছে এবং খসড়া অবস্থায় রাখা হয়েছে।';
  }else{
  $title=trim((string)($_POST['title_bn']??''));$en=trim((string)($_POST['title_en']??''));$alt=trim((string)($_POST['alt_text']??''));$status=(string)($_POST['status']??'draft');
  if($title===''||madokmukto_media_text_length($title)>255||madokmukto_media_text_length($en)>255||madokmukto_media_text_length($alt)>255||!in_array($status,['draft','published','archived'],true))throw new InvalidArgumentException('শিরোনাম বা অবস্থা সঠিক নয়।');
  if(!isset($_FILES['image'])||!is_array($_FILES['image']))throw new InvalidArgumentException('একটি ছবি নির্বাচন করুন।');
  $file=$_FILES['image'];$uploadError=(int)($file['error']??UPLOAD_ERR_NO_FILE);
  if($uploadError!==UPLOAD_ERR_OK)throw new InvalidArgumentException(madokmukto_media_upload_error_message($uploadError));
  $tmpPath=(string)($file['tmp_name']??'');$fileSize=(int)($file['size']??0);
  if(!class_exists('finfo'))throw new RuntimeException('PHP fileinfo extension is required for secure image uploads.');
  $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($tmpPath);
  if(!is_string($mime))throw new InvalidArgumentException('ছবির ফাইলটি বৈধ নয়।');
  $extension=madokmukto_media_validate_image($tmpPath,$mime,$fileSize);
  $name=bin2hex(random_bytes(18)).'.'.$extension;$dest=$uploadDir.'/'.$name;
  if(!move_uploaded_file($file['tmp_name'],$dest))throw new RuntimeException('ছবি আপলোড করা যায়নি。');$uploadedFilePath=$dest;
  $path='uploads/gallery/'.$name;
  try{$q=$pdo->prepare('INSERT INTO media_gallery(title_bn,title_en,file_path,alt_text,status,uploaded_by) VALUES(?,?,?,?,?,?)');$q->execute([$title,$en?:null,$path,$alt?:$title,$status,(int)$user['id']]);$id=(int)$pdo->lastInsertId();if(madokmukto_media_lifecycle_ready($pdo))madokmukto_media_sync_homepage_usage($pdo,$id,$status);admin_audit_required($pdo,(int)$user['id'],'gallery_image_uploaded','media_gallery',$id);$success='ছবি গ্যালারিতে যুক্ত হয়েছে।';}
  catch(Throwable $e){@unlink($dest);throw $e;}
  }
  $pdo->commit();$uploadedFilePath=null;if($deleteAfterCommit!==null&&is_file($deleteAfterCommit))@unlink($deleteAfterCommit);
 }catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();if($uploadedFilePath!==null&&is_file($uploadedFilePath))@unlink($uploadedFilePath);$error=$e->getMessage();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($uploadedFilePath!==null&&is_file($uploadedFilePath))@unlink($uploadedFilePath);error_log('Gallery module: '.$e->getMessage());$error='ছবি সংরক্ষণ করা যায়নি। প্রয়োজনীয় ডাটাবেজ মাইগ্রেশন হয়েছে কি না যাচাই করুন।';}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: gallery.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'গ্যালারির পরিবর্তন সংরক্ষিত হয়েছে।'; }
$rows=[];$trashRows=[];$lifecycleReady=false;
try{
 $lifecycleReady=madokmukto_media_lifecycle_ready($pdo);
 if($lifecycleReady){
  $rows=$pdo->query('SELECT g.id,g.title_bn,g.title_en,g.file_path,g.alt_text,g.status,g.created_at FROM media_gallery g WHERE NOT EXISTS (SELECT 1 FROM media_gallery_trash t WHERE t.media_id=g.id) ORDER BY g.id DESC LIMIT 100')->fetchAll();
  $trashRows=$pdo->query('SELECT g.id,g.title_bn,g.file_path,g.alt_text,g.status,t.deleted_at FROM media_gallery_trash t INNER JOIN media_gallery g ON g.id=t.media_id ORDER BY t.deleted_at DESC LIMIT 100')->fetchAll();
 }else{
  $rows=$pdo->query('SELECT id,title_bn,title_en,file_path,alt_text,status,created_at FROM media_gallery ORDER BY id DESC LIMIT 100')->fetchAll();
 }
}catch(Throwable $e){$error=$error?:'গ্যালারি টেবিল পাওয়া যায়নি। database/migrations/002_media_gallery.sql ইমপোর্ট করুন।';}
function ge($v):string{return admin_escape((string)($v??''));}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>মিডিয়া গ্যালারি</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1100px,calc(100% - 30px));margin:auto}header{background:#103b31;color:#fff;padding:17px}header a{float:right;color:white}main{padding:25px 0}.panel{background:white;border:1px solid #e1e9df;border-radius:14px;padding:19px;margin-bottom:17px}label{display:block;font-weight:650;margin:12px 0 6px}input,select{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}button{background:#176344;color:white;border:0;border-radius:9px;padding:11px 16px;font:inherit;font-weight:700;margin-top:14px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.msg{padding:11px;background:#eaf7ed;border-radius:8px;margin:10px 0}.err{background:#fff0ec;color:#943d2a}.gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}.item{border:1px solid #e4ebe2;border-radius:12px;overflow:hidden;background:#fff}.item img{width:100%;height:155px;object-fit:cover;display:block}.item div{padding:12px}.muted{font-size:13px;color:#718078}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:14px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
</head><body class="admin-module-page"><?php admin_render_header($user, 'মিডিয়া গ্যালারি', 'gallery'); ?><main class="wrap"><h1>ছবি ও মিডিয়া গ্যালারি</h1><?php if($error):?><div class="msg err"><?=ge($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=ge($success)?></div><?php endif;?>
<section class="panel"><h2>নতুন ছবি আপলোড</h2><p class="muted">JPG, PNG বা WebP · সর্বোচ্চ ৫ MB। অনুমতি ছাড়া ব্যক্তিগত/সংবেদনশীল ছবি প্রকাশ করবেন না।</p><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=ge(admin_csrf_token())?>"><div class="grid"><div><label>বাংলা শিরোনাম *</label><input name="title_bn" maxlength="255" required></div><div><label>English title</label><input name="title_en" maxlength="255"></div><div><label>ছবির বিকল্প লেখা (Alt text)</label><input name="alt_text" maxlength="255"></div><div><label>প্রকাশনার অবস্থা</label><select name="status"><option value="draft">খসড়া</option><option value="published">প্রকাশিত</option></select></div></div><label>ছবি নির্বাচন *</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required><button>আপলোড করুন</button></form></section>
<section class="panel"><h2>সাম্প্রতিক ছবি</h2><div class="gallery"><?php foreach($rows as $r):?><article class="item"><img src="../<?=ge($r['file_path'])?>" alt="<?=ge($r['alt_text'])?>" loading="lazy"><div><strong><?=ge($r['title_bn'])?></strong><p class="muted"><?=ge($r['status'])?> · <?=ge($r['created_at'])?></p><form method="post"><input type="hidden" name="csrf" value="<?=ge(admin_csrf_token())?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label>বাংলা শিরোনাম</label><input name="title_bn" maxlength="255" required value="<?=ge($r['title_bn'])?>"><label>English title</label><input name="title_en" maxlength="255" value="<?=ge($r['title_en'])?>"><label>Alt text</label><input name="alt_text" maxlength="255" value="<?=ge($r['alt_text'])?>"><button>তথ্য আপডেট</button></form><form method="post"><input type="hidden" name="csrf" value="<?=ge(admin_csrf_token())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><select name="status"><option value="draft" <?=$r['status']==='draft'?'selected':''?>>খসড়া</option><option value="published" <?=$r['status']==='published'?'selected':''?>>প্রকাশিত</option><option value="archived" <?=$r['status']==='archived'?'selected':''?>>আর্কাইভ</option></select><button>অবস্থা সেভ</button></form><form method="post" onsubmit="return confirm('ছবিটি ট্র্যাশে পাঠাবেন? ফাইলটি পুনরুদ্ধারের জন্য সংরক্ষিত থাকবে।')"><input type="hidden" name="csrf" value="<?=ge(admin_csrf_token())?>"><input type="hidden" name="action" value="trash"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button style="background:#9a392d">ট্র্যাশে পাঠান</button></form></div></article><?php endforeach;?><?php if(!$rows):?><p>এখনো কোনো ছবি যুক্ত হয়নি।</p><?php endif;?></div></section>
<?php if($lifecycleReady):?><section class="panel"><h2>ট্র্যাশ / পুনরুদ্ধার</h2><p class="muted">ট্র্যাশে পাঠানো ছবির ফাইল স্থায়ীভাবে মুছে ফেলা হয় না। পুনরুদ্ধার করলে ছবিটি খসড়া অবস্থায় ফিরবে।</p><div class="gallery"><?php foreach($trashRows as $tr):?><article class="item"><img src="../<?=ge($tr['file_path'])?>" alt="<?=ge($tr['alt_text'])?>" loading="lazy"><div><strong><?=ge($tr['title_bn'])?></strong><p class="muted">ট্র্যাশে: <?=ge($tr['deleted_at'])?></p><form method="post"><input type="hidden" name="csrf" value="<?=ge(admin_csrf_token())?>"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?=(int)$tr['id']?>"><button>পুনরুদ্ধার করুন</button></form></div></article><?php endforeach;?><?php if(!$trashRows):?><p>ট্র্যাশ খালি।</p><?php endif;?></div></section><?php endif;?></main></body></html>