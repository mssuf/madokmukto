<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
if (!in_array((string)$user['role'], ['super_admin','admin','editor'], true)) { http_response_code(403); exit('অনুমতি নেই।'); }
$pdo = admin_pdo(); $error=''; $success='';
function ce($v): string { return admin_escape((string)($v ?? '')); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) $error='সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    else try {
        $pdo->beginTransaction();
        $action=(string)($_POST['action']??'save');
        $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT)?:0;
        if ($action==='delete') {
            if ($id<1) throw new InvalidArgumentException('প্রকল্প নির্বাচন সঠিক নয়।');
            $q=$pdo->prepare('DELETE FROM campaigns WHERE id=?'); $q->execute([$id]);
            if (!$q->rowCount()) throw new InvalidArgumentException('প্রকল্পটি পাওয়া যায়নি।');
            admin_audit_required($pdo,(int)$user['id'],'campaign_deleted','campaign',$id); $success='প্রকল্প/তহবিল মুছে ফেলা হয়েছে।';
        } else {
            $type=(string)($_POST['campaign_type']??'project');
            $slug=strtolower(trim((string)($_POST['slug']??'')));
            $title=trim((string)($_POST['title_bn']??'')); $titleEn=trim((string)($_POST['title_en']??''));
            $desc=trim((string)($_POST['description_bn']??'')); $descEn=trim((string)($_POST['description_en']??''));
            $target=trim((string)($_POST['target_amount']??'')); $start=trim((string)($_POST['starts_on']??'')); $end=trim((string)($_POST['ends_on']??''));
            $status=(string)($_POST['status']??'draft'); $featured=isset($_POST['is_featured'])?1:0;
            $order=filter_var($_POST['sort_order']??0,FILTER_VALIDATE_INT);
            if (!in_array($type,['fund','project'],true) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$slug) || strlen($slug)>100) throw new InvalidArgumentException('ধরন ও URL slug সঠিকভাবে দিন (ইংরেজি ছোট হাতের অক্ষর, সংখ্যা ও হাইফেন)।');
            if ($title==='' || mb_strlen($title)>255 || mb_strlen($titleEn)>255 || mb_strlen($desc)>20000 || mb_strlen($descEn)>20000) throw new InvalidArgumentException('বাংলা শিরোনাম আবশ্যক; শিরোনাম সর্বোচ্চ ২৫৫ এবং বিবরণ সর্বোচ্চ ২০,০০০ অক্ষর হতে পারবে।');
            if ($target!=='' && (!is_numeric($target) || (float)$target<0 || (float)$target>999999999999.99)) throw new InvalidArgumentException('লক্ষ্যমাত্রার পরিমাণ সঠিক নয়।');
            foreach (['শুরুর তারিখ'=>$start,'শেষের তারিখ'=>$end] as $label=>$date) if ($date!=='' && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) throw new InvalidArgumentException($label.' সঠিক নয়।');
            if ($start!=='' && $end!=='' && $end<$start) throw new InvalidArgumentException('শেষের তারিখ শুরুর তারিখের আগে হতে পারবে না।');
            if (!in_array($status,['draft','active','completed','paused'],true) || $order===false) throw new InvalidArgumentException('প্রকাশের অবস্থা বা ক্রম সঠিক নয়।');
            $values=[$type,$slug,$title,$titleEn?:null,$desc?:null,$descEn?:null,$target!==''?$target:null,$start?:null,$end?:null,$status,$featured,(int)$order,(int)$user['id']];
            if ($id>0) {
                $values[]=$id;
                $q=$pdo->prepare('UPDATE campaigns SET campaign_type=?,slug=?,title_bn=?,title_en=?,description_bn=?,description_en=?,target_amount=?,starts_on=?,ends_on=?,status=?,is_featured=?,sort_order=?,updated_by=? WHERE id=?');
                $q->execute($values);
                $check=$pdo->prepare('SELECT id FROM campaigns WHERE id=?');$check->execute([$id]);if(!$check->fetch())throw new InvalidArgumentException('সম্পাদনার প্রকল্পটি পাওয়া যায়নি।');
                admin_audit_required($pdo,(int)$user['id'],'campaign_updated','campaign',$id);$success='প্রকল্প/তহবিল আপডেট হয়েছে।';
            } else {
                $values[]=(int)$user['id'];
                $q=$pdo->prepare('INSERT INTO campaigns(campaign_type,slug,title_bn,title_en,description_bn,description_en,target_amount,starts_on,ends_on,status,is_featured,sort_order,updated_by,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $q->execute($values);$id=(int)$pdo->lastInsertId();
                admin_audit_required($pdo,(int)$user['id'],'campaign_created','campaign',$id);$success='নতুন প্রকল্প/তহবিল সংরক্ষণ হয়েছে।';
            }
        }
        $pdo->commit();
    } catch (InvalidArgumentException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error=$e->getMessage(); }
      catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); if ((string)$e->getCode()==='23000') $error='এই URL slug আগে ব্যবহার হয়েছে। অন্য slug দিন.'; else { error_log('Campaign manager: '.$e->getMessage()); $error='তথ্য সংরক্ষণ করা যায়নি। ডেটাবেজ আপডেট হয়েছে কি না পরীক্ষা করুন।'; } }
      catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('Campaign manager: '.$e->getMessage()); $error='তথ্য সংরক্ষণ করা যায়নি।'; }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && $success!=='') { header('Location: campaigns.php?saved=1'); exit; }
if (isset($_GET['saved'])) $success='প্রকল্প/তহবিলের পরিবর্তন সংরক্ষিত হয়েছে।';
$edit=null;$editId=(int)($_GET['edit']??0);if($editId>0){$q=$pdo->prepare('SELECT * FROM campaigns WHERE id=?');$q->execute([$editId]);$edit=$q->fetch()?:null;}
$rows=$pdo->query('SELECT id,campaign_type,slug,title_bn,target_amount,status,is_featured,sort_order FROM campaigns ORDER BY sort_order ASC,id DESC LIMIT 200')->fetchAll();
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>তহবিল ও প্রকল্প ব্যবস্থাপনা</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified2"><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1100px,calc(100% - 28px));margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{float:right;color:#fff}main{padding:24px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin:16px 0}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}label{display:block;font-weight:650;margin:12px 0 6px}input,textarea,select{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}textarea{min-height:95px}button,.btn{border:0;border-radius:9px;background:#176344;color:#fff;padding:10px 14px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;margin-top:12px}.danger{background:#963b30}.msg{padding:11px;border-radius:9px;background:#eaf7ed;margin:12px 0}.err{background:#fff0ec;color:#943d2a}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:720px}td,th{text-align:left;padding:10px;border-bottom:1px solid #edf1ec}.actions{display:flex;gap:8px;align-items:center}.actions form{margin:0}.actions button{margin:0}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:14px}}
</style></head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · তহবিল ও প্রকল্প</strong><a href="index.php?page=dashboard">ড্যাশবোর্ড</a></div></header><main class="wrap"><h1>তহবিল ও প্রকল্প ব্যবস্থাপনা</h1><p>তহবিল ও সামাজিক প্রকল্পের পরিচিতি, লক্ষ্যমাত্রা, সময়সীমা এবং প্রকাশের অবস্থা পরিচালনা করুন। Draft অবস্থার তথ্য পাবলিক সাইটে প্রকাশের জন্য নয়।</p>
<?php if($error):?><div class="msg err"><?=ce($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=ce($success)?></div><?php endif;?>
<section class="panel"><h2><?=$edit?'তথ্য সম্পাদনা':'নতুন তহবিল/প্রকল্প যুক্ত করুন'?></h2><form method="post"><input type="hidden" name="csrf" value="<?=ce(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=ce($edit['id']??0)?>"><div class="grid">
<div><label>ধরন *</label><select name="campaign_type"><option value="project" <?=($edit['campaign_type']??'project')==='project'?'selected':''?>>সামাজিক প্রকল্প</option><option value="fund" <?=($edit['campaign_type']??'')==='fund'?'selected':''?>>অনুদান তহবিল</option></select></div>
<div><label>URL slug *</label><input name="slug" maxlength="100" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?=ce($edit['slug']??'')?>" placeholder="winter-relief-2026"></div>
<div><label>বাংলা শিরোনাম *</label><input name="title_bn" maxlength="255" required value="<?=ce($edit['title_bn']??'')?>"></div>
<div><label>English title</label><input name="title_en" maxlength="255" value="<?=ce($edit['title_en']??'')?>"></div>
<div><label>লক্ষ্যমাত্রা (৳)</label><input name="target_amount" type="number" min="0" step="0.01" value="<?=ce($edit['target_amount']??'')?>"></div>
<div><label>প্রকাশের অবস্থা</label><select name="status"><?php foreach(['draft'=>'খসড়া','active'=>'চলমান','paused'=>'স্থগিত','completed'=>'সম্পন্ন'] as $k=>$v):?><option value="<?=$k?>" <?=($edit['status']??'draft')===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></div>
<div><label>শুরুর তারিখ</label><input type="date" name="starts_on" value="<?=ce($edit['starts_on']??'')?>"></div>
<div><label>শেষের তারিখ</label><input type="date" name="ends_on" value="<?=ce($edit['ends_on']??'')?>"></div>
<div><label>প্রদর্শনের ক্রম</label><input type="number" name="sort_order" value="<?=ce($edit['sort_order']??0)?>"></div>
<div style="display:flex;align-items:end;gap:8px;padding-bottom:10px"><input style="width:auto" type="checkbox" name="is_featured" value="1" <?=!empty($edit['is_featured'])?'checked':''?>> <label style="margin:0">বিশেষভাবে প্রদর্শন</label></div></div>
<label>বাংলা বিবরণ</label><textarea name="description_bn"><?=ce($edit['description_bn']??'')?></textarea><label>English description</label><textarea name="description_en"><?=ce($edit['description_en']??'')?></textarea><button type="submit">সংরক্ষণ করুন</button> <a class="btn" href="campaigns.php">নতুন এন্ট্রি</a></form></section>
<section class="panel"><h2>সংরক্ষিত তহবিল ও প্রকল্প</h2><div class="table"><table><thead><tr><th>নাম</th><th>ধরন</th><th>লক্ষ্যমাত্রা</th><th>অবস্থা</th><th>বিশেষ</th><th>কাজ</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=ce($row['title_bn'])?><br><small><?=ce($row['slug'])?></small></td><td><?=$row['campaign_type']==='fund'?'তহবিল':'প্রকল্প'?></td><td><?=$row['target_amount']===null?'—':'৳'.number_format((float)$row['target_amount'],2)?></td><td><?=ce(['draft'=>'খসড়া','active'=>'চলমান','paused'=>'স্থগিত','completed'=>'সম্পন্ন'][$row['status']]??$row['status'])?></td><td><?=$row['is_featured']?'হ্যাঁ':'না'?></td><td><div class="actions"><a href="?edit=<?=(int)$row['id']?>">সম্পাদনা</a><form method="post" onsubmit="return confirm('এই এন্ট্রি স্থায়ীভাবে মুছে ফেলবেন?')"><input type="hidden" name="csrf" value="<?=ce(admin_csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="danger" type="submit">মুছুন</button></form></div></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6">এখনো কোনো তহবিল বা প্রকল্প যোগ করা হয়নি।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>