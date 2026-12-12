<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
$pdo = admin_pdo();

$allowedRoles = ['super_admin', 'admin', 'editor'];
if (!in_array((string) $user['role'], $allowedRoles, true)) {
    http_response_code(403);
    exit('এই বিভাগ ব্যবহারের অনুমতি নেই।');
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'create') {
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $area = trim((string) ($_POST['area'] ?? ''));
                if ($name === '' || mb_strlen($name) > 180) {
                    throw new InvalidArgumentException('সদস্যের নাম লিখুন (সর্বোচ্চ ১৮০ অক্ষর)।');
                }
                if ($phone !== '' && mb_strlen($phone) > 30) {
                    throw new InvalidArgumentException('মোবাইল নম্বর সর্বোচ্চ ৩০ অক্ষরের হতে পারবে।');
                }
                if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
                    throw new InvalidArgumentException('ইমেইল ঠিকানা সঠিক নয়।');
                }
                if (mb_strlen($area) > 180) {
                    throw new InvalidArgumentException('এলাকার নাম সর্বোচ্চ ১৮০ অক্ষরের হতে পারবে।');
                }
                $code = 'MMF-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    "INSERT INTO members (member_code, full_name, phone, email, area, status)
                     VALUES (:code, :name, :phone, :email, :area, 'pending')"
                );
                $stmt->execute([
                    'code' => $code,
                    'name' => $name,
                    'phone' => $phone !== '' ? $phone : null,
                    'email' => $email !== '' ? $email : null,
                    'area' => $area !== '' ? $area : null,
                ]);
                admin_audit_required($pdo, (int) $user['id'], 'member_created', 'member', (int) $pdo->lastInsertId());
                $pdo->commit();
                $success = 'নতুন সদস্যের তথ্য সংরক্ষণ করা হয়েছে। অনুমোদনের আগে অবস্থা অপেক্ষমাণ থাকবে।';
            } elseif ($action === 'edit') {
                $id = filter_var($_POST['member_id'] ?? null, FILTER_VALIDATE_INT);
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $area = trim((string) ($_POST['area'] ?? ''));
                if (!$id || $name === '' || mb_strlen($name) > 180 || mb_strlen($phone) > 30 || mb_strlen($area) > 180) {
                    throw new InvalidArgumentException('সদস্যের তথ্য সঠিক নয়।');
                }
                if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
                    throw new InvalidArgumentException('ইমেইল ঠিকানা সঠিক নয়।');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE members SET full_name=:name, phone=:phone, email=:email, area=:area WHERE id=:id');
                $stmt->execute(['name'=>$name,'phone'=>$phone !== '' ? $phone : null,'email'=>$email !== '' ? $email : null,'area'=>$area !== '' ? $area : null,'id'=>$id]);
                admin_audit_required($pdo, (int)$user['id'], 'member_updated', 'member', (int)$id);
                $pdo->commit();
                $success = 'সদস্যের তথ্য সংশোধন করা হয়েছে।';
            } elseif ($action === 'status') {
                $id = filter_var($_POST['member_id'] ?? null, FILTER_VALIDATE_INT);
                $status = (string) ($_POST['status'] ?? '');
                $validStatuses = ['pending', 'approved', 'rejected', 'inactive'];
                if (!$id || !in_array($status, $validStatuses, true)) {
                    throw new InvalidArgumentException('সদস্য বা অবস্থা সঠিক নয়।');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    "UPDATE members SET status = :status,
                     approved_at = CASE WHEN :approved = 'approved' THEN COALESCE(approved_at, NOW()) ELSE NULL END
                     WHERE id = :id"
                );
                $stmt->execute(['status' => $status, 'approved' => $status, 'id' => $id]);
                if ($stmt->rowCount() > 0) {
                    admin_audit_required($pdo, (int) $user['id'], 'member_status_changed', 'member', (int) $id);
                    $pdo->commit();
                    $success = 'সদস্যের অবস্থা আপডেট হয়েছে।';
                } else {
                    $pdo->rollBack();
                    $check = $pdo->prepare('SELECT id FROM members WHERE id = :id');
                    $check->execute(['id' => $id]);
                    $success = $check->fetchColumn() ? 'অবস্থার কোনো পরিবর্তন প্রয়োজন হয়নি।' : 'সদস্যটি পাওয়া যায়নি।';
                }
            } else {
                throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
            }
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Madokmukto member module error: ' . $exception->getMessage());
            $error = 'তথ্য সংরক্ষণ করা যায়নি। ইনপুট ও ডাটাবেজ সংযোগ পরীক্ষা করুন।';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: members.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'সদস্যের তথ্য সংরক্ষণ করা হয়েছে।'; }
$filter = (string) ($_GET['status'] ?? '');
$validFilters = ['pending', 'approved', 'rejected', 'inactive'];
$where = in_array($filter, $validFilters, true) ? ' WHERE status = :status' : '';
$stmt = $pdo->prepare('SELECT id, member_code, full_name, phone, email, area, status, created_at FROM members' . $where . ' ORDER BY id DESC LIMIT 200');
$stmt->execute($where !== '' ? ['status' => $filter] : []);
$members = $stmt->fetchAll();

function member_status_label(string $status): string
{
    return [
        'pending' => 'অপেক্ষমাণ',
        'approved' => 'অনুমোদিত',
        'rejected' => 'বাতিল',
        'inactive' => 'নিষ্ক্রিয়',
    ][$status] ?? $status;
}

?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>সদস্য ব্যবস্থাপনা | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}header{background:#103b31;color:#fff;padding:16px 0}.wrap{width:min(1120px,calc(100% - 30px));margin:auto}.top{display:flex;justify-content:space-between;align-items:center;gap:12px}.top a{color:#fff}.top strong{font-size:18px}main{padding:26px 0 50px}h1{font-size:25px;margin:0 0 18px}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin:0 0 18px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}label{display:block;font-weight:650;margin:0 0 6px}input,select{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}button,.btn{display:inline-block;border:0;border-radius:9px;background:#176344;color:white;padding:11px 15px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}.filters{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.filters a{padding:7px 11px;border:1px solid #dce6dc;border-radius:30px;color:#24533e;text-decoration:none;font-size:14px}.notice{padding:11px 13px;border-radius:9px;margin:0 0 14px}.error{background:#fff0ec;color:#943d2a}.success{background:#eaf7ed;color:#205b32}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:760px}th,td{text-align:left;padding:11px;border-bottom:1px solid #edf1ec;font-size:14px;vertical-align:top}th{color:#65766b;background:#f8faf6}.status-form{display:flex;gap:6px}.status-form select{min-width:130px;padding:7px}.status-form button{padding:7px 10px;font-size:13px}.muted{color:#748078;font-size:13px}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:15px}h1{font-size:22px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified1">
</head><body>
<header><div class="wrap top"><strong>মাদকমুক্ত ফাউন্ডেশন · সদস্য ব্যবস্থাপনা</strong><a href="index.php?page=dashboard">ড্যাশবোর্ডে ফিরুন</a></div></header>
<main class="wrap"><h1>সদস্য নিবন্ধন ও অনুমোদন</h1>
<?php if ($error !== ''): ?><div class="notice error"><?= admin_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="notice success"><?= admin_escape($success) ?></div><?php endif; ?>
<section class="panel"><h2>নতুন সদস্য যুক্ত করুন</h2><form method="post"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="create">
<div class="grid"><div><label for="full_name">পূর্ণ নাম *</label><input id="full_name" name="full_name" maxlength="180" required></div><div><label for="phone">মোবাইল নম্বর</label><input id="phone" name="phone" maxlength="30" inputmode="tel"></div><div><label for="email">ইমেইল</label><input id="email" name="email" type="email" maxlength="190"></div><div><label for="area">এলাকা / ইউনিয়ন</label><input id="area" name="area" maxlength="180"></div></div><button type="submit" style="margin-top:15px">সদস্য সংরক্ষণ করুন</button></form></section>
<section class="panel"><h2>সদস্য তালিকা</h2><nav class="filters"><a href="members.php">সব</a><?php foreach ($validFilters as $s): ?><a href="members.php?status=<?= rawurlencode($s) ?>"><?= admin_escape(member_status_label($s)) ?></a><?php endforeach; ?></nav>
<div class="table-wrap"><table><thead><tr><th>আইডি</th><th>নাম ও যোগাযোগ</th><th>এলাকা</th><th>অবস্থা</th><th>নিবন্ধনের তারিখ</th><th>অবস্থা পরিবর্তন</th></tr></thead><tbody>
<?php foreach ($members as $m): ?><tr><td><?= admin_escape((string)$m['member_code']) ?></td><td><strong><?= admin_escape((string)$m['full_name']) ?></strong><br><span class="muted"><?= admin_escape((string)($m['phone'] ?? '')) ?> · <?= admin_escape((string)($m['email'] ?? '')) ?></span></td><td><?= admin_escape((string)($m['area'] ?? '—')) ?></td><td><?= admin_escape(member_status_label((string)$m['status'])) ?></td><td><?= admin_escape((string)$m['created_at']) ?></td><td><details><summary>সম্পাদনা</summary><form method="post" style="min-width:230px;padding:8px"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>"><label>নাম</label><input name="full_name" maxlength="180" required value="<?= admin_escape((string)$m['full_name']) ?>"><label>মোবাইল</label><input name="phone" maxlength="30" value="<?= admin_escape((string)($m['phone'] ?? '')) ?>"><label>ইমেইল</label><input name="email" type="email" maxlength="190" value="<?= admin_escape((string)($m['email'] ?? '')) ?>"><label>এলাকা</label><input name="area" maxlength="180" value="<?= admin_escape((string)($m['area'] ?? '')) ?>"><button type="submit">তথ্য আপডেট</button></form></details><form class="status-form" method="post"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>"><select name="status"><?php foreach ($validStatuses as $s): ?><option value="<?= admin_escape($s) ?>" <?= $m['status'] === $s ? 'selected' : '' ?>><?= admin_escape(member_status_label($s)) ?></option><?php endforeach; ?></select><button type="submit">সেভ</button></form></td></tr><?php endforeach; ?>
<?php if (!$members): ?><tr><td colspan="6">কোনো সদস্য পাওয়া যায়নি।</td></tr><?php endif; ?>
</tbody></table></div><p class="muted">নিরাপত্তার জন্য সর্বশেষ ২০০টি রেকর্ড দেখানো হচ্ছে।</p></section>
</main></body></html>
