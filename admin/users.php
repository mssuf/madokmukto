<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
if ((string) $user['role'] !== 'super_admin') {
    http_response_code(403);
    exit('শুধুমাত্র Super Admin এই বিভাগ ব্যবহার করতে পারবেন।');
}
$pdo = admin_pdo();
$error = '';
$success = '';
$roles = ['admin', 'editor', 'accounts', 'reviewer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'create') {
                $name = trim((string) ($_POST['name'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $password = (string) ($_POST['password'] ?? '');
                $role = (string) ($_POST['role'] ?? 'reviewer');
                if ($name === '' || mb_strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                    || strlen($email) > 190 || !in_array($role, $roles, true)
                    || strlen($password) < 12 || strlen($password) > 72) {
                    throw new InvalidArgumentException('নাম, ইমেইল, দায়িত্ব এবং কমপক্ষে ১২ অক্ষর ও সর্বোচ্চ ৭২ বাইটের পাসওয়ার্ড সঠিকভাবে দিন।');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO admin_users (name,email,password_hash,role,status) VALUES (:name,:email,:hash,:role,"active")');
                $stmt->execute(['name' => $name, 'email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
                $id = (int) $pdo->lastInsertId();
                admin_audit_required($pdo, (int) $user['id'], 'admin_user_created', 'admin_user', $id);
                $pdo->commit();
                $success = 'নতুন অ্যাডমিন অ্যাকাউন্ট তৈরি হয়েছে।';
            } elseif ($action === 'update') {
                $id = (int) ($_POST['id'] ?? 0);
                $role = (string) ($_POST['role'] ?? '');
                $status = (string) ($_POST['status'] ?? '');
                if ($id < 1 || $id === (int) $user['id']) {
                    throw new InvalidArgumentException('নিজের অ্যাকাউন্টের দায়িত্ব বা অবস্থা এই পেজ থেকে পরিবর্তন করা যাবে না।');
                }
                if (!in_array($role, $roles, true) && $role !== 'super_admin') {
                    throw new InvalidArgumentException('নির্বাচিত দায়িত্ব সঠিক নয়।');
                }
                if (!in_array($status, ['active', 'disabled'], true)) {
                    throw new InvalidArgumentException('অ্যাকাউন্টের অবস্থা সঠিক নয়।');
                }
                $pdo->beginTransaction();
                // Lock the active Super Admin set first so simultaneous role changes
                // cannot each observe the same last-admin count and disable both.
                $activeSuperAdmins = $pdo->query(
                    "SELECT id FROM admin_users WHERE role='super_admin' AND status='active' FOR UPDATE"
                )->fetchAll(PDO::FETCH_COLUMN);
                $lock = $pdo->prepare('SELECT id, role, status FROM admin_users WHERE id = :id FOR UPDATE');
                $lock->execute(['id' => $id]);
                $target = $lock->fetch();
                if (!$target) {
                    throw new InvalidArgumentException('অ্যাডমিন অ্যাকাউন্ট পাওয়া যায়নি।');
                }
                if ($target['role'] === 'super_admin' && $target['status'] === 'active'
                    && ($role !== 'super_admin' || $status !== 'active')
                    && count($activeSuperAdmins) <= 1) {
                    throw new InvalidArgumentException('সিস্টেমে অন্তত একজন সক্রিয় Super Admin থাকতে হবে।');
                }
                $update = $pdo->prepare('UPDATE admin_users SET role=:role, status=:status WHERE id=:id');
                $update->execute(['role' => $role, 'status' => $status, 'id' => $id]);
                admin_audit_required($pdo, (int) $user['id'], 'admin_user_updated', 'admin_user', $id);
                $pdo->commit();
                $success = 'অ্যাডমিনের দায়িত্ব ও অ্যাকাউন্টের অবস্থা আপডেট হয়েছে।';
            } else {
                throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
            }
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin user management: ' . $exception->getMessage());
            $error = 'অ্যাকাউন্ট সংরক্ষণ করা যায়নি। ইমেইলটি আগে ব্যবহৃত হয়েছে কি না পরীক্ষা করুন।';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: users.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'অ্যাডমিন অ্যাকাউন্টের পরিবর্তন সংরক্ষিত হয়েছে।'; }
$admins = $pdo->query('SELECT id,name,email,role,status,last_login_at,created_at FROM admin_users ORDER BY id ASC')->fetchAll();
function admin_role_label(string $role): string {
    $labels = ['super_admin'=>'Super Admin','admin'=>'Admin','editor'=>'Editor','accounts'=>'Accounts','reviewer'=>'Reviewer'];
    return $labels[$role] ?? $role;
}
?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>অ্যাডমিন অ্যাকাউন্ট | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1100px,calc(100% - 28px));margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{color:#fff;float:right}main{padding:24px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:18px;margin-bottom:16px}label{display:block;font-weight:650;margin:10px 0 5px}input,select{width:100%;padding:10px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}button{background:#176344;color:#fff;border:0;border-radius:8px;padding:10px 14px;font:inherit;font-weight:700;cursor:pointer}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.msg{padding:11px;border-radius:8px;background:#eaf7ed;margin:12px 0}.err{background:#fff0ec;color:#943d2a}.table{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:760px}th,td{text-align:left;padding:10px;border-bottom:1px solid #e8eee7;vertical-align:middle}td form{display:flex;gap:6px;align-items:center}td select{min-width:115px}.muted{font-size:13px;color:#718078;line-height:1.6}@media(max-width:600px){.grid{grid-template-columns:1fr}.panel{padding:14px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified2">
</head><body><header><div class="wrap"><strong>অ্যাডমিন অ্যাকাউন্ট ব্যবস্থাপনা</strong><a href="index.php?page=dashboard">ড্যাশবোর্ড</a></div></header><main class="wrap">
<h1>অ্যাডমিন তৈরি ও দায়িত্ব নিয়ন্ত্রণ</h1><p class="muted">শুধুমাত্র Super Admin এই পেজ ব্যবহার করতে পারবেন। অন্তত একজন সক্রিয় Super Admin থাকা বাধ্যতামূলক। নিজের অ্যাকাউন্টের পাসওয়ার্ড পরিবর্তন করতে “আমার অ্যাকাউন্ট” ব্যবহার করুন।</p>
<?php if($error!==''):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?><?php if($success!==''):?><div class="msg"><?=admin_escape($success)?></div><?php endif;?>
<section class="panel"><h2>নতুন অ্যাডমিন তৈরি</h2><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="create"><div class="grid"><div><label>পূর্ণ নাম</label><input name="name" maxlength="150" required></div><div><label>ইমেইল</label><input name="email" type="email" maxlength="190" required></div><div><label>প্রাথমিক পাসওয়ার্ড (১২–৭২ বাইট)</label><input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div><div><label>দায়িত্ব</label><select name="role"><option value="reviewer">Reviewer</option><option value="editor">Editor</option><option value="accounts">Accounts</option><option value="admin">Admin</option></select></div></div><button type="submit">অ্যাডমিন তৈরি করুন</button></form></section>
<section class="panel"><h2>অ্যাডমিন তালিকা</h2><div class="table"><table><thead><tr><th>নাম / ইমেইল</th><th>বর্তমান দায়িত্ব</th><th>অবস্থা</th><th>সর্বশেষ লগইন</th><th>পরিবর্তন</th></tr></thead><tbody>
<?php foreach($admins as $admin):?><tr><td><strong><?=admin_escape((string)$admin['name'])?></strong><br><small><?=admin_escape((string)$admin['email'])?></small></td><td><?=admin_escape(admin_role_label((string)$admin['role']))?></td><td><?= $admin['status']==='active'?'সক্রিয়':'নিষ্ক্রিয়' ?></td><td><?=admin_escape((string)($admin['last_login_at']??'এখনো লগইন করেননি'))?></td><td>
<?php if((int)$admin['id']===(int)$user['id']):?><span class="muted">নিজের অ্যাকাউন্ট</span><?php else:?>
<form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$admin['id']?>"><select name="role" aria-label="দায়িত্ব"><option value="super_admin" <?=$admin['role']==='super_admin'?'selected':''?>>Super Admin</option><option value="admin" <?=$admin['role']==='admin'?'selected':''?>>Admin</option><option value="editor" <?=$admin['role']==='editor'?'selected':''?>>Editor</option><option value="accounts" <?=$admin['role']==='accounts'?'selected':''?>>Accounts</option><option value="reviewer" <?=$admin['role']==='reviewer'?'selected':''?>>Reviewer</option></select><select name="status" aria-label="অ্যাকাউন্ট অবস্থা"><option value="active" <?=$admin['status']==='active'?'selected':''?>>সক্রিয়</option><option value="disabled" <?=$admin['status']==='disabled'?'selected':''?>>নিষ্ক্রিয়</option></select><button type="submit">সংরক্ষণ</button></form><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div></section></main></body></html>