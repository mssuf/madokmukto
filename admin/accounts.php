<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'finance.account.manage');
header('Cache-Control: private, no-store');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
$pdo = admin_pdo();
$error = '';
$success = '';
$types = ['asset'=>'সম্পদ','liability'=>'দায়','equity'=>'তহবিল/স্বত্ব','income'=>'আয়','expense'=>'ব্যয়'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $code = trim((string)($_POST['account_code'] ?? ''));
        $name = trim((string)($_POST['name_bn'] ?? ''));
        $type = (string)($_POST['account_type'] ?? '');
        $parent = (int)($_POST['parent_id'] ?? 0);
        $isGroup = isset($_POST['is_group']) ? 1 : 0;
        try {
            if (!preg_match('/^[A-Za-z0-9-]{2,24}$/', $code) || $name === '' || mb_strlen($name) > 180 || !isset($types[$type])) {
                throw new InvalidArgumentException('হিসাব কোড, নাম ও হিসাবের ধরন সঠিকভাবে দিন।');
            }
            if ($parent > 0) {
                $check = $pdo->prepare('SELECT account_type,is_group FROM chart_of_accounts WHERE id=:id AND is_active=1');
                $check->execute(['id'=>$parent]);
                $parentRow = $check->fetch();
                if (!$parentRow || (int)$parentRow['is_group'] !== 1 || $parentRow['account_type'] !== $type) {
                    throw new InvalidArgumentException('Parent account অবশ্যই একই ধরনের সক্রিয় Group Account হতে হবে।');
                }
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO chart_of_accounts(account_code,name_bn,account_type,parent_id,is_group,created_by) VALUES(:code,:name,:type,:parent,:is_group,:admin)');
            $stmt->execute(['code'=>$code,'name'=>$name,'type'=>$type,'parent'=>$parent ?: null,'is_group'=>$isGroup,'admin'=>(int)$user['id']]);
            admin_audit_required($pdo,(int)$user['id'],'chart_account_created','chart_of_account',(int)$pdo->lastInsertId());
            $pdo->commit();
            $success = 'নতুন হিসাবের খাত তৈরি হয়েছে।';
        } catch (InvalidArgumentException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = $e->getMessage(); }
        catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('Chart of accounts save failed: '.$e->getMessage()); $error = 'হিসাবের খাত সংরক্ষণ হয়নি। কোডটি আগে থেকে আছে কি না যাচাই করুন।'; }
    }
}
$rows = [];
$groups = [];
try {
    $rows = $pdo->query("SELECT a.id,a.account_code,a.name_bn,a.account_type,a.is_group,a.is_active,p.name_bn AS parent_name FROM chart_of_accounts a LEFT JOIN chart_of_accounts p ON p.id=a.parent_id ORDER BY a.account_code")->fetchAll();
    $groups = $pdo->query("SELECT id,account_code,name_bn,account_type FROM chart_of_accounts WHERE is_group=1 AND is_active=1 ORDER BY account_code")->fetchAll();
} catch (Throwable $e) { $error = $error ?: 'হিসাবের স্কিমা প্রস্তুত নয়। Super Admin-কে Migration 020 প্রয়োগ করতে বলুন।'; }
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>হিসাবের খাত | Admin</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"></head><body class="admin-module-page">
<?php admin_render_header($user,'হিসাবের খাত','accounts'); ?>
<main class="wrap"><h1>Chart of Accounts · হিসাবের খাত</h1><p>প্রতিটি লেনদেনের জন্য নির্দিষ্ট সম্পদ, দায়, তহবিল, আয় বা ব্যয়ের হিসাব নির্বাচন করুন।</p>
<?php if($error):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=admin_escape($success)?></div><?php endif;?>
<section class="panel"><h2>নতুন হিসাবের খাত</h2><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><div class="grid"><div><label>হিসাব কোড *</label><input name="account_code" maxlength="24" required pattern="[A-Za-z0-9-]{2,24}"></div><div><label>বাংলা নাম *</label><input name="name_bn" maxlength="180" required></div><div><label>হিসাবের ধরন *</label><select name="account_type" required><?php foreach($types as $key=>$label):?><option value="<?=admin_escape($key)?>"><?=admin_escape($label)?></option><?php endforeach;?></select></div><div><label>Parent Group (ঐচ্ছিক)</label><select name="parent_id"><option value="0">মূল হিসাব</option><?php foreach($groups as $g):?><option value="<?= (int)$g['id']?>"><?=admin_escape($g['account_code'].' · '.$g['name_bn'])?></option><?php endforeach;?></select></div></div><label><input type="checkbox" name="is_group" value="1"> এটি Group Account (এখানে সরাসরি Journal পোস্ট হবে না)</label><button type="submit">হিসাবের খাত যোগ করুন</button></form></section>
<section class="panel"><h2>হিসাবের খাতসমূহ</h2><div class="table"><table><thead><tr><th>কোড</th><th>নাম</th><th>ধরন</th><th>Parent</th><th>ধরন</th><th>অবস্থা</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=admin_escape($r['account_code'])?></td><td><?=admin_escape($r['name_bn'])?></td><td><?=admin_escape($types[$r['account_type']]??$r['account_type'])?></td><td><?=admin_escape($r['parent_name']?:'—')?></td><td><?=((int)$r['is_group']===1)?'Group':'Ledger'?></td><td><?=((int)$r['is_active']===1)?'সক্রিয়':'নিষ্ক্রিয়'?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6">কোনো হিসাবের খাত পাওয়া যায়নি। Migration 020 প্রয়োগ করুন।</td></tr><?php endif;?></tbody></table></div></section>
<p class="muted">একবার কোনো হিসাব ব্যবহৃত হলে সেটি মুছে ফেলা যাবে না। ভবিষ্যতে নিষ্ক্রিয় করার ব্যবস্থা থাকবে; পুরোনো জার্নাল অক্ষত থাকবে।</p></main></body></html>