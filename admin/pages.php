<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/admin_auth.php';
$user=admin_require_login();
if(!in_array((string)$user['role'],['super_admin','admin','editor'],true)){http_response_code(403);exit('এই বিভাগের অনুমতি নেই।');}
$pdo=admin_pdo();$error='';$success='';
function page_slug(string $s):string{$s=strtolower(trim($s));$s=preg_replace('/[^a-z0-9]+/','-',$s)??'';$s=trim($s,'-');return $s!==''?$s:'page-'.bin2hex(random_bytes(4));}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_verify_csrf())$error='সেশন যাচাই হয়নি।';
 else try{$pdo->beginTransaction();
  $action=(string)($_POST['action']??'save');$id=(int)($_POST['id']??0);
  if($action==='delete'){
   if($id<1)throw new InvalidArgumentException('পেজ নির্বাচন সঠিক নয়।');
   $q=$pdo->prepare('DELETE FROM pages WHERE id=?');$q->execute([$id]);
   if(!$q->rowCount())throw new InvalidArgumentException('পেজটি পাওয়া যায়নি।');
   admin_audit_required($pdo,(int)$user['id'],'page_deleted','page',$id);$success='পেজ মুছে ফেলা হয়েছে।';
  }else{
  $title=trim((string)($_POST['title_bn']??''));$slug=page_slug((string)($_POST['slug']??$title));
  $en=trim((string)($_POST['title_en']??''));$bn=(string)($_POST['body_bn']??'');$bodyEn=(string)($_POST['body_en']??'');$status=(string)($_POST['status']??'draft');
  if($title===''||mb_strlen($title)>255||mb_strlen($en)>255||mb_strlen($slug)>160||!preg_match('/^[a-z0-9-]+$/',$slug)||mb_strlen($bn)>200000||mb_strlen($bodyEn)>200000||!in_array($status,['draft','published','archived'],true))throw new InvalidArgumentException('শিরোনাম, স্লাগ বা প্রকাশনার অবস্থা সঠিক নয়।');
  $published=$status==='published'?date('Y-m-d H:i:s'):null;
  if($id>0){$q=$pdo->prepare('UPDATE pages SET slug=?,title_bn=?,title_en=?,body_bn=?,body_en=?,status=?,published_at=COALESCE(?,published_at) WHERE id=?');$q->execute([$slug,$title,$en?:null,$bn,$bodyEn,$status,$published,$id]);admin_audit_required($pdo,(int)$user['id'],'page_updated','page',$id);$success='পেজ আপডেট হয়েছে।';}
  else{$q=$pdo->prepare('INSERT INTO pages(slug,title_bn,title_en,body_bn,body_en,status,published_at) VALUES(?,?,?,?,?,?,?)');$q->execute([$slug,$title,$en?:null,$bn,$bodyEn,$status,$published]);$id=(int)$pdo->lastInsertId();admin_audit_required($pdo,(int)$user['id'],'page_created','page',$id);$success='নতুন পেজ তৈরি হয়েছে।';}
  }
 $pdo->commit();}catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Pages module: '.$e->getMessage());$error='সংরক্ষণ করা যায়নি। একই স্লাগ আগে ব্যবহৃত হয়েছে কি না দেখুন।';}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: pages.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'পেজের পরিবর্তন সংরক্ষণ করা হয়েছে।'; }
$edit=null;$editId=(int)($_GET['edit']??0);if($editId){$q=$pdo->prepare('SELECT * FROM pages WHERE id=?');$q->execute([$editId]);$edit=$q->fetch()?:null;}
$rows=$pdo->query('SELECT id,slug,title_bn,title_en,status,updated_at FROM pages ORDER BY updated_at DESC LIMIT 100')->fetchAll();
function pe($v):string{return admin_escape((string)($v??''));}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>পেজ ব্যবস্থাপনা</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1100px,calc(100% - 30px));margin:auto}header{background:#103b31;color:#fff;padding:17px}header a{color:#fff;float:right}main{padding:25px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:19px;margin-bottom:17px}label{display:block;font-weight:650;margin:12px 0 6px}input,select,textarea{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}textarea{min-height:150px}button,.btn{display:inline-block;background:#176344;color:white;border:0;border-radius:9px;padding:11px 16px;font:inherit;font-weight:700;margin-top:14px;text-decoration:none}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.msg{padding:11px;background:#eaf7ed;border-radius:8px;margin:10px 0}.err{background:#fff0ec;color:#943d2a}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:620px}td,th{text-align:left;padding:10px;border-bottom:1px solid #eee;font-size:14px}.muted{color:#718078;font-size:13px}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:14px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified2">
</head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · পেজ ব্যবস্থাপনা</strong><a href="dashboard.php">ড্যাশবোর্ড</a></div></header><main class="wrap"><h1>ওয়েবসাইটের পেজ ও কনটেন্ট</h1>
<?php if($error):?><div class="msg err"><?=pe($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=pe($success)?></div><?php endif;?>
<section class="panel"><h2><?=$edit?'পেজ সম্পাদনা':'নতুন পেজ তৈরি'?></h2><form method="post"><input type="hidden" name="csrf" value="<?=pe(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=pe($edit['id']??0)?>"><div class="grid"><div><label>বাংলা শিরোনাম *</label><input name="title_bn" maxlength="255" required value="<?=pe($edit['title_bn']??'')?>"></div><div><label>English title</label><input name="title_en" maxlength="255" value="<?=pe($edit['title_en']??'')?>"></div><div><label>URL slug (English)</label><input name="slug" maxlength="160" placeholder="about-foundation" value="<?=pe($edit['slug']??'')?>"></div><div><label>প্রকাশনার অবস্থা</label><select name="status"><option value="draft" <?=($edit['status']??'draft')==='draft'?'selected':''?>>খসড়া</option><option value="published" <?=($edit['status']??'')==='published'?'selected':''?>>প্রকাশিত</option><option value="archived" <?=($edit['status']??'')==='archived'?'selected':''?>>আর্কাইভ</option></select></div></div><label>বাংলা কনটেন্ট</label><textarea name="body_bn"><?=pe($edit['body_bn']??'')?></textarea><label>English content</label><textarea name="body_en"><?=pe($edit['body_en']??'')?></textarea><button type="submit">সংরক্ষণ করুন</button> <a class="btn" href="pages.php">নতুন পেজ</a></form></section>
<section class="panel"><h2>পেজ তালিকা</h2><div class="table"><table><thead><tr><th>শিরোনাম</th><th>Slug</th><th>অবস্থা</th><th>সর্বশেষ আপডেট</th><th>কাজ</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=pe($r['title_bn'])?></td><td><?=pe($r['slug'])?></td><td><?=pe($r['status'])?></td><td><?=pe($r['updated_at'])?></td><td><a href="?edit=<?=(int)$r['id']?>">সম্পাদনা</a> <form method="post" style="display:inline" onsubmit="return confirm('এই পেজটি স্থায়ীভাবে মুছে ফেলবেন?')"><input type="hidden" name="csrf" value="<?=pe(admin_csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button type="submit" style="background:#9a392d">মুছুন</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5">এখনো কোনো পেজ তৈরি হয়নি।</td></tr><?php endif;?></tbody></table></div></section><p class="muted">প্রকাশিত পেজ হোমপেজের “আরও তথ্য” অংশে দেখা যাবে। বিস্তারিত পেজের লিংক: page.php?slug=আপনার-slug</p></main></body></html>