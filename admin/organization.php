<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'content.manage');
$pdo = admin_pdo();
$orgTableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('departments','committee_members')");
$orgSchemaReady = (int) $orgTableCheck->fetchColumn() === 2;
$error = '';
$success = '';

if ($orgSchemaReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করুন।';
    } else {
        try {
            $pdo->beginTransaction();
            $action = (string) ($_POST['action'] ?? '');
            $id = (int) ($_POST['id'] ?? 0);
            if ($action === 'delete_department') {
                if ($id < 1) throw new InvalidArgumentException('বিভাগ নির্বাচন সঠিক নয়।');
                $stmt = $pdo->prepare('DELETE FROM departments WHERE id=?');
                $stmt->execute([$id]);
                if (!$stmt->rowCount()) throw new InvalidArgumentException('বিভাগটি পাওয়া যায়নি।');
                admin_audit_required($pdo, (int) $user['id'], 'department_deleted', 'department', $id);
                $success = 'বিভাগ মুছে ফেলা হয়েছে। সংশ্লিষ্ট কমিটি সদস্যদের বিভাগ সংযোগ অক্ষত রেখে NULL করা হয়েছে।';
            } elseif ($action === 'delete_committee') {
                if ($id < 1) throw new InvalidArgumentException('কমিটি সদস্য নির্বাচন সঠিক নয়।');
                $stmt = $pdo->prepare('DELETE FROM committee_members WHERE id=?');
                $stmt->execute([$id]);
                if (!$stmt->rowCount()) throw new InvalidArgumentException('কমিটি সদস্য পাওয়া যায়নি।');
                admin_audit_required($pdo, (int) $user['id'], 'committee_member_deleted', 'committee_member', $id);
                $success = 'কমিটি সদস্য মুছে ফেলা হয়েছে।';
            } elseif ($action === 'save_department') {
                $name = trim((string) ($_POST['name_bn'] ?? ''));
                $nameEn = trim((string) ($_POST['name_en'] ?? ''));
                $code = strtoupper(trim((string) ($_POST['department_code'] ?? '')));
                $description = trim((string) ($_POST['description'] ?? ''));
                $status = (string) ($_POST['status'] ?? 'active');
                if ($name === '' || !preg_match('/^[A-Z0-9-]{2,40}$/', $code) || mb_strlen($name) > 180
                    || mb_strlen($nameEn) > 180 || mb_strlen($description) > 5000
                    || !in_array($status, ['active','inactive'], true)) {
                    throw new InvalidArgumentException('বিভাগের নাম, ইউনিক কোড অথবা অবস্থা সঠিক নয়।');
                }
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE departments SET name_bn=?,name_en=?,department_code=?,description=?,status=? WHERE id=?');
                    $stmt->execute([$name,$nameEn ?: null,$code,$description ?: null,$status,$id]);
                    $check = $pdo->prepare('SELECT id FROM departments WHERE id=?'); $check->execute([$id]);
                    if (!$check->fetch()) throw new InvalidArgumentException('সম্পাদনার বিভাগ পাওয়া যায়নি।');
                    admin_audit_required($pdo,(int)$user['id'],'department_updated','department',$id);
                    $success = 'বিভাগ আপডেট হয়েছে।';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO departments(name_bn,name_en,department_code,description,status,created_by) VALUES(?,?,?,?,?,?)');
                    $stmt->execute([$name,$nameEn ?: null,$code,$description ?: null,$status,(int)$user['id']]);
                    $id = (int)$pdo->lastInsertId();
                    admin_audit_required($pdo,(int)$user['id'],'department_created','department',$id);
                    $success = 'নতুন বিভাগ তৈরি হয়েছে।';
                }
            } elseif ($action === 'save_committee') {
                $name = trim((string) ($_POST['name_bn'] ?? ''));
                $nameEn = trim((string) ($_POST['name_en'] ?? ''));
                $designation = trim((string) ($_POST['designation_bn'] ?? ''));
                $designationEn = trim((string) ($_POST['designation_en'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = trim((string) ($_POST['email'] ?? ''));
                $departmentId = (int) ($_POST['department_id'] ?? 0);
                $start = trim((string) ($_POST['term_start'] ?? ''));
                $end = trim((string) ($_POST['term_end'] ?? ''));
                $sort = (int) ($_POST['sort_order'] ?? 0);
                $status = (string) ($_POST['status'] ?? 'active');
                foreach (['term_start'=>$start,'term_end'=>$end] as $field=>$date) {
                    if ($date !== '') { $parsed = DateTime::createFromFormat('!Y-m-d',$date); if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new InvalidArgumentException('কমিটির মেয়াদের তারিখ সঠিক নয়।'); }
                }
                if ($name === '' || $designation === '' || mb_strlen($name)>180 || mb_strlen($nameEn)>180
                    || mb_strlen($designation)>180 || mb_strlen($designationEn)>180 || mb_strlen($phone)>30
                    || ($email !== '' && !filter_var($email,FILTER_VALIDATE_EMAIL))
                    || !in_array($status,['active','inactive'],true) || $sort < 0 || $sort > 100000) {
                    throw new InvalidArgumentException('কমিটি সদস্যের তথ্য যাচাই করুন।');
                }
                if ($departmentId > 0) { $check=$pdo->prepare('SELECT id FROM departments WHERE id=?');$check->execute([$departmentId]);if(!$check->fetch())throw new InvalidArgumentException('নির্বাচিত বিভাগ পাওয়া যায়নি।'); }
                if ($id > 0) {
                    $stmt=$pdo->prepare('UPDATE committee_members SET name_bn=?,name_en=?,designation_bn=?,designation_en=?,department_id=?,phone=?,email=?,term_start=?,term_end=?,sort_order=?,status=? WHERE id=?');
                    $stmt->execute([$name,$nameEn ?: null,$designation,$designationEn ?: null,$departmentId ?: null,$phone ?: null,$email ?: null,$start ?: null,$end ?: null,$sort,$status,$id]);
                    $check=$pdo->prepare('SELECT id FROM committee_members WHERE id=?');$check->execute([$id]);if(!$check->fetch())throw new InvalidArgumentException('সম্পাদনার কমিটি সদস্য পাওয়া যায়নি।');
                    admin_audit_required($pdo,(int)$user['id'],'committee_member_updated','committee_member',$id);
                    $success='কমিটি সদস্যের তথ্য আপডেট হয়েছে।';
                } else {
                    $stmt=$pdo->prepare('INSERT INTO committee_members(name_bn,name_en,designation_bn,designation_en,department_id,phone,email,term_start,term_end,sort_order,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([$name,$nameEn ?: null,$designation,$designationEn ?: null,$departmentId ?: null,$phone ?: null,$email ?: null,$start ?: null,$end ?: null,$sort,$status,(int)$user['id']]);
                    $id=(int)$pdo->lastInsertId();
                    admin_audit_required($pdo,(int)$user['id'],'committee_member_created','committee_member',$id);
                    $success='কমিটি সদস্য যুক্ত হয়েছে।';
                }
            } else {
                throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
            }
            $pdo->commit();
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Organization module failed: ' . $exception->getMessage());
            $error = 'তথ্য সংরক্ষণ করা যায়নি। ইউনিক কোড বা ডেটাবেজ সংযোগ পরীক্ষা করুন।';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: organization.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') $success = 'সাংগঠনিক তথ্য সংরক্ষণ করা হয়েছে।';

$editDepartment = null;
$editCommittee = null;
$departmentId = (int) ($_GET['edit_department'] ?? 0);
$committeeId = (int) ($_GET['edit_committee'] ?? 0);
if ($departmentId > 0) { $stmt=$pdo->prepare('SELECT * FROM departments WHERE id=?');$stmt->execute([$departmentId]);$editDepartment=$stmt->fetch() ?: null; }
if ($committeeId > 0) { $stmt=$pdo->prepare('SELECT * FROM committee_members WHERE id=?');$stmt->execute([$committeeId]);$editCommittee=$stmt->fetch() ?: null; }
$departments = [];
$members = [];
if ($orgSchemaReady) {
    $departments = $pdo->query('SELECT id,name_bn,department_code,status FROM departments ORDER BY name_bn ASC')->fetchAll(PDO::FETCH_ASSOC);
    $members = $pdo->query('SELECT c.*,d.name_bn AS department_name FROM committee_members c LEFT JOIN departments d ON d.id=c.department_id ORDER BY c.sort_order ASC,c.id ASC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
}
function organization_escape($value): string { return admin_escape((string)($value ?? '')); }
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>সাংগঠনিক কাঠামো | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="../assets/css/admin-organization.css?v=20261213-org1"><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"></head>
<body class="admin-module-page organization-page"><?php admin_render_header($user,'সাংগঠনিক কাঠামো','organization'); ?>
<main id="admin-main-content" class="organization-wrap" tabindex="-1">
<header class="organization-hero"><div><span>FOUNDATION STRUCTURE</span><h1>কমিটি ও বিভাগ ব্যবস্থাপনা</h1><p>প্রতিষ্ঠানের বিভাগ, দায়িত্ব ও কমিটি সদস্যদের তথ্য এক জায়গা থেকে পরিচালনা করুন।</p></div><b aria-hidden="true">⌘</b></header>
<?php if(!$orgSchemaReady): ?><div class="org-message org-error" role="status">সাংগঠনিক কাঠামো চালু করতে Migration 022 প্রয়োগ প্রয়োজন। <a href="database-update.php">ডেটাবেজ আপডেট খুলুন</a>। বিদ্যমান তথ্য অক্ষত থাকবে।</div><?php endif; ?>
<?php if($error):?><div class="org-message org-error" role="alert"><?=organization_escape($error)?></div><?php endif;?><?php if($success):?><div class="org-message org-success" role="status"><?=organization_escape($success)?></div><?php endif;?>
<div class="org-grid">
<section class="org-panel"><div class="org-panel-heading"><div><span>DEPARTMENTS</span><h2><?=$editDepartment?'বিভাগ সম্পাদনা':'নতুন বিভাগ'?></h2></div></div>
<form method="post"><input type="hidden" name="csrf" value="<?=organization_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="save_department"><input type="hidden" name="id" value="<?=(int)($editDepartment['id']??0)?>">
<label>বিভাগের নাম *</label><input name="name_bn" maxlength="180" required value="<?=organization_escape($editDepartment['name_bn']??'')?>">
<label>English name</label><input name="name_en" maxlength="180" value="<?=organization_escape($editDepartment['name_en']??'')?>">
<label>বিভাগ কোড *</label><input name="department_code" maxlength="40" pattern="[A-Za-z0-9-]{2,40}" required value="<?=organization_escape($editDepartment['department_code']??'')?>" placeholder="FINANCE">
<label>বিবরণ</label><textarea name="description" rows="3"><?=organization_escape($editDepartment['description']??'')?></textarea>
<label>অবস্থা</label><select name="status"><option value="active" <?=($editDepartment['status']??'active')==='active'?'selected':''?>>সক্রিয়</option><option value="inactive" <?=($editDepartment['status']??'')==='inactive'?'selected':''?>>নিষ্ক্রিয়</option></select>
<div class="org-actions"><button type="submit">বিভাগ সংরক্ষণ</button><a href="organization.php">রিসেট</a></div></form>
<div class="org-list"><h3>বিভাগ তালিকা (<?=count($departments)?>)</h3><?php foreach($departments as $department):?><div class="org-list-row"><div><strong><?=organization_escape($department['name_bn'])?></strong><small><?=organization_escape($department['department_code'])?> · <?= $department['status']==='active'?'সক্রিয়':'নিষ্ক্রিয়'?></small></div><a href="?edit_department=<?=(int)$department['id']?>">সম্পাদনা</a><form method="post" onsubmit="return confirm('বিভাগটি মুছে ফেলবেন? কমিটি সদস্যদের বিভাগ সংযোগ বিচ্ছিন্ন হবে।')"><input type="hidden" name="csrf" value="<?=organization_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="delete_department"><input type="hidden" name="id" value="<?=(int)$department['id']?>"><button type="submit">মুছুন</button></form></div><?php endforeach;?><?php if(!$departments):?><p class="org-empty">এখনো বিভাগ তৈরি হয়নি।</p><?php endif;?></div>
</section>
<section class="org-panel"><div class="org-panel-heading"><div><span>FOUNDATION COMMITTEE</span><h2><?=$editCommittee?'কমিটি সদস্য সম্পাদনা':'কমিটি সদস্য যুক্ত করুন'?></h2></div></div>
<form method="post"><input type="hidden" name="csrf" value="<?=organization_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="save_committee"><input type="hidden" name="id" value="<?=(int)($editCommittee['id']??0)?>">
<div class="org-form-grid"><div><label>নাম *</label><input name="name_bn" maxlength="180" required value="<?=organization_escape($editCommittee['name_bn']??'')?>"></div><div><label>English name</label><input name="name_en" maxlength="180" value="<?=organization_escape($editCommittee['name_en']??'')?>"></div><div><label>পদবি *</label><input name="designation_bn" maxlength="180" required value="<?=organization_escape($editCommittee['designation_bn']??'')?>"></div><div><label>English designation</label><input name="designation_en" maxlength="180" value="<?=organization_escape($editCommittee['designation_en']??'')?>"></div><div><label>বিভাগ</label><select name="department_id"><option value="0">বিভাগ নির্বাচন</option><?php foreach($departments as $department):?><option value="<?=(int)$department['id']?>" <?=((int)($editCommittee['department_id']??0)===(int)$department['id'])?'selected':''?>><?=organization_escape($department['name_bn'])?></option><?php endforeach;?></select></div><div><label>মোবাইল</label><input name="phone" maxlength="30" value="<?=organization_escape($editCommittee['phone']??'')?>"></div><div><label>ইমেইল</label><input type="email" name="email" maxlength="190" value="<?=organization_escape($editCommittee['email']??'')?>"></div><div><label>ক্রম</label><input type="number" name="sort_order" min="0" max="100000" value="<?=organization_escape($editCommittee['sort_order']??0)?>"></div><div><label>মেয়াদ শুরু</label><input type="date" name="term_start" value="<?=organization_escape($editCommittee['term_start']??'')?>"></div><div><label>মেয়াদ শেষ</label><input type="date" name="term_end" value="<?=organization_escape($editCommittee['term_end']??'')?>"></div></div>
<label>অবস্থা</label><select name="status"><option value="active" <?=($editCommittee['status']??'active')==='active'?'selected':''?>>সক্রিয়</option><option value="inactive" <?=($editCommittee['status']??'')==='inactive'?'selected':''?>>নিষ্ক্রিয়</option></select>
<div class="org-actions"><button type="submit">কমিটি তথ্য সংরক্ষণ</button><a href="organization.php">রিসেট</a></div></form>
<div class="org-list"><h3>কমিটি তালিকা (<?=count($members)?>)</h3><?php foreach($members as $member):?><div class="org-list-row"><div><strong><?=organization_escape($member['name_bn'])?></strong><small><?=organization_escape($member['designation_bn'])?> · <?=organization_escape($member['department_name']??'বিভাগ নির্ধারিত নয়')?></small></div><a href="?edit_committee=<?=(int)$member['id']?>">সম্পাদনা</a><form method="post" onsubmit="return confirm('কমিটি সদস্যকে মুছে ফেলবেন?')"><input type="hidden" name="csrf" value="<?=organization_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="delete_committee"><input type="hidden" name="id" value="<?=(int)$member['id']?>"><button type="submit">মুছুন</button></form></div><?php endforeach;?><?php if(!$members):?><p class="org-empty">এখনো কমিটি সদস্য যুক্ত হয়নি।</p><?php endif;?></div>
</section></div></main></body></html>
