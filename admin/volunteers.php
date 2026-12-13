<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
$pdo = admin_pdo();

admin_require_permission($user, 'content.manage');

$error = '';
$success = '';
$statuses = ['pending', 'approved', 'rejected', 'inactive'];
function volunteer_status_label(string $status): string
{
    return ['pending'=>'অপেক্ষমাণ','approved'=>'অনুমোদিত','rejected'=>'বাতিল','inactive'=>'নিষ্ক্রিয়'][$status] ?? $status;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        try {
            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'create') {
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $area = trim((string) ($_POST['area'] ?? ''));
                $interests = trim((string) ($_POST['interests'] ?? ''));
                if ($name === '' || mb_strlen($name) > 180) throw new InvalidArgumentException('স্বেচ্ছাসেবকের নাম লিখুন (সর্বোচ্চ ১৮০ অক্ষর)।');
                if (mb_strlen($phone) > 30) throw new InvalidArgumentException('মোবাইল নম্বর সর্বোচ্চ ৩০ অক্ষরের হতে পারবে।');
                if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) throw new InvalidArgumentException('ইমেইল ঠিকানা সঠিক নয়।');
                if (mb_strlen($area) > 180 || mb_strlen($interests) > 500) throw new InvalidArgumentException('এলাকা বা আগ্রহের তথ্য নির্ধারিত সীমা অতিক্রম করেছে।');
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO volunteers (full_name, phone, email, area, interests, status) VALUES (:name,:phone,:email,:area,:interests,'pending')");
                $stmt->execute([
                    'name'=>$name, 'phone'=>$phone !== '' ? $phone : null,
                    'email'=>$email !== '' ? $email : null, 'area'=>$area !== '' ? $area : null,
                    'interests'=>$interests !== '' ? $interests : null
                ]);
                $id = (int) $pdo->lastInsertId();
                admin_audit_required($pdo, (int)$user['id'], 'volunteer_created', 'volunteer', $id);
                $pdo->commit();
                $success = 'স্বেচ্ছাসেবকের তথ্য সংরক্ষিত হয়েছে। অনুমোদনের আগে অবস্থা অপেক্ষমাণ থাকবে।';
            } elseif ($action === 'edit') {
                $id = filter_var($_POST['volunteer_id'] ?? null, FILTER_VALIDATE_INT);
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $area = trim((string) ($_POST['area'] ?? ''));
                $interests = trim((string) ($_POST['interests'] ?? ''));
                if (!$id || $name === '' || mb_strlen($name) > 180 || mb_strlen($phone) > 30 || mb_strlen($area) > 180 || mb_strlen($interests) > 500) {
                    throw new InvalidArgumentException('স্বেচ্ছাসেবকের তথ্য সঠিক নয়।');
                }
                if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
                    throw new InvalidArgumentException('ইমেইল ঠিকানা সঠিক নয়।');
                }
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE volunteers SET full_name=:name, phone=:phone, email=:email, area=:area, interests=:interests WHERE id=:id');
                $stmt->execute(['name'=>$name,'phone'=>$phone !== '' ? $phone : null,'email'=>$email !== '' ? $email : null,'area'=>$area !== '' ? $area : null,'interests'=>$interests !== '' ? $interests : null,'id'=>$id]);
                admin_audit_required($pdo, (int)$user['id'], 'volunteer_updated', 'volunteer', (int)$id);
                $pdo->commit();
                $success = 'স্বেচ্ছাসেবকের তথ্য সংশোধন করা হয়েছে।';
            } elseif ($action === 'status') {
                $id = filter_var($_POST['volunteer_id'] ?? null, FILTER_VALIDATE_INT);
                $status = (string) ($_POST['status'] ?? '');
                if (!$id || !in_array($status, $statuses, true)) throw new InvalidArgumentException('স্বেচ্ছাসেবক বা অবস্থা সঠিক নয়।');
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE volunteers SET status=:status WHERE id=:id');
                $stmt->execute(['status'=>$status,'id'=>$id]);
                if ($stmt->rowCount() > 0) {
                    admin_audit_required($pdo, (int)$user['id'], 'volunteer_status_changed', 'volunteer', (int)$id);
                    $pdo->commit();
                    $success = 'স্বেচ্ছাসেবকের অবস্থা আপডেট হয়েছে।';
                } else {
                    $pdo->rollBack();
                    $check = $pdo->prepare('SELECT id FROM volunteers WHERE id=:id');
                    $check->execute(['id'=>$id]);
                    $success = $check->fetchColumn() ? 'অবস্থার কোনো পরিবর্তন প্রয়োজন হয়নি।' : 'স্বেচ্ছাসেবকটি পাওয়া যায়নি।';
                }
            } else {
                throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
            }
        } catch (InvalidArgumentException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Madokmukto volunteer module error: ' . $e->getMessage());
            $error = 'তথ্য সংরক্ষণ করা যায়নি। ডাটাবেজ সংযোগ ও ইনপুট পরীক্ষা করুন।';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: volunteers.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'স্বেচ্ছাসেবকের তথ্য সংরক্ষণ করা হয়েছে।'; }
$filter = (string) ($_GET['status'] ?? '');
if (!in_array($filter, $statuses, true)) { $filter = ''; }
$search = trim((string) ($_GET['q'] ?? ''));
if (function_exists('mb_substr')) { $search = mb_substr($search, 0, 100); } else { $search = substr($search, 0, 100); }

$whereParts = [];
$queryParams = [];
if ($filter !== '') {
    $whereParts[] = 'status = :status';
    $queryParams['status'] = $filter;
}
if ($search !== '') {
    $whereParts[] = '(full_name LIKE :search_name OR phone LIKE :search_phone OR email LIKE :search_email OR area LIKE :search_area OR interests LIKE :search_interests)';
    $searchTerm = '%' . $search . '%';
    $queryParams['search_name'] = $searchTerm;
    $queryParams['search_phone'] = $searchTerm;
    $queryParams['search_email'] = $searchTerm;
    $queryParams['search_area'] = $searchTerm;
    $queryParams['search_interests'] = $searchTerm;
}
$where = $whereParts ? ' WHERE ' . implode(' AND ', $whereParts) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM volunteers' . $where);
$countStmt->execute($queryParams);
$resultCount = (int) $countStmt->fetchColumn();

$statusCounts = ['pending'=>0,'approved'=>0,'rejected'=>0,'inactive'=>0];
$countRows = $pdo->query('SELECT status, COUNT(*) AS total FROM volunteers GROUP BY status')->fetchAll(PDO::FETCH_ASSOC);
$totalVolunteers = 0;
foreach ($countRows as $countRow) {
    $countStatus = (string) ($countRow['status'] ?? '');
    $countValue = (int) ($countRow['total'] ?? 0);
    $totalVolunteers += $countValue;
    if (array_key_exists($countStatus, $statusCounts)) { $statusCounts[$countStatus] = $countValue; }
}

$stmt = $pdo->prepare('SELECT id,full_name,phone,email,area,interests,status,created_at FROM volunteers' . $where . ' ORDER BY id DESC LIMIT 200');
$stmt->execute($queryParams);
$volunteers = $stmt->fetchAll();
?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>স্বেচ্ছাসেবক ব্যবস্থাপনা | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}header{background:#103b31;color:#fff;padding:16px 0}.wrap{width:min(1120px,calc(100% - 30px));margin:auto}.top{display:flex;justify-content:space-between;align-items:center;gap:12px}.top a{color:#fff}main{padding:26px 0 50px}h1{font-size:25px;margin:0 0 18px}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin:0 0 18px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}label{display:block;font-weight:650;margin:0 0 6px}input,select,textarea{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}button{display:inline-block;border:0;border-radius:9px;background:#176344;color:white;padding:11px 15px;font:inherit;font-weight:700;cursor:pointer}.filters{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.filters a{padding:7px 11px;border:1px solid #dce6dc;border-radius:30px;color:#24533e;text-decoration:none;font-size:14px}.notice{padding:11px 13px;border-radius:9px;margin:0 0 14px}.error{background:#fff0ec;color:#943d2a}.success{background:#eaf7ed;color:#205b32}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{text-align:left;padding:11px;border-bottom:1px solid #edf1ec;font-size:14px;vertical-align:top}th{color:#65766b;background:#f8faf6}.status-form{display:flex;gap:6px}.status-form select{min-width:125px;padding:7px}.status-form button{padding:7px 10px;font-size:13px}.muted{color:#748078;font-size:13px}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:15px}h1{font-size:22px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="stylesheet" href="../assets/css/admin-volunteers.css?v=20261213-volunteers1">
</head><body class="admin-module-page">
<?php admin_render_header($user, 'স্বেচ্ছাসেবক ব্যবস্থাপনা', 'volunteers'); ?>
<main class="wrap"><h1>স্বেচ্ছাসেবক নিবন্ধন ও অনুমোদন</h1>
<?php if ($error !== ''): ?><div class="notice error"><?= admin_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="notice success"><?= admin_escape($success) ?></div><?php endif; ?>
<section class="panel"><h2>নতুন স্বেচ্ছাসেবক যুক্ত করুন</h2><form method="post"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="create">
<div class="grid"><div><label for="full_name">পূর্ণ নাম *</label><input id="full_name" name="full_name" maxlength="180" required></div><div><label for="phone">মোবাইল নম্বর</label><input id="phone" name="phone" maxlength="30" inputmode="tel"></div><div><label for="email">ইমেইল</label><input id="email" name="email" type="email" maxlength="190"></div><div><label for="area">এলাকা / ইউনিয়ন</label><input id="area" name="area" maxlength="180"></div><div style="grid-column:1/-1"><label for="interests">কাজের আগ্রহ / দক্ষতা</label><textarea id="interests" name="interests" maxlength="500" rows="3"></textarea></div></div><button type="submit" style="margin-top:15px">স্বেচ্ছাসেবক সংরক্ষণ করুন</button></form></section>
<section class="volunteer-summary" aria-label="স্বেচ্ছাসেবকের সারসংক্ষেপ">
<div class="volunteer-stat"><span>মোট স্বেচ্ছাসেবক</span><strong><?= number_format($totalVolunteers) ?></strong><small>সব নিবন্ধন</small></div>
<div class="volunteer-stat"><span>অপেক্ষমাণ</span><strong><?= number_format($statusCounts['pending']) ?></strong><small>অনুমোদনের অপেক্ষায়</small></div>
<div class="volunteer-stat"><span>অনুমোদিত</span><strong><?= number_format($statusCounts['approved']) ?></strong><small>অনুমোদিত স্বেচ্ছাসেবক</small></div>
<div class="volunteer-stat"><span>বাতিল</span><strong><?= number_format($statusCounts['rejected']) ?></strong><small>অনুমোদিত হয়নি</small></div>
<div class="volunteer-stat"><span>নিষ্ক্রিয়</span><strong><?= number_format($statusCounts['inactive']) ?></strong><small>বর্তমানে নিষ্ক্রিয়</small></div>
</section>
<section class="panel"><div class="volunteer-list-heading"><div><h2>স্বেচ্ছাসেবক তালিকা</h2><p class="muted">নিবন্ধন, যোগাযোগ, দক্ষতা ও অনুমোদনের অবস্থা।</p></div><span class="volunteer-result-count" aria-live="polite"><?= number_format($resultCount) ?>টি ফলাফল</span></div>
<form class="volunteer-search" method="get" role="search"><div class="volunteer-search-field"><label for="volunteer-search-input">স্বেচ্ছাসেবক খুঁজুন</label><input id="volunteer-search-input" type="search" name="q" maxlength="100" value="<?= admin_escape($search) ?>" placeholder="নাম, ফোন, ইমেইল, এলাকা বা দক্ষতা"></div><?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= admin_escape($filter) ?>"><?php endif; ?><button type="submit">খুঁজুন</button><?php if ($search !== '' || $filter !== ''): ?><a class="volunteer-clear" href="volunteers.php">ফিল্টার মুছুন</a><?php endif; ?></form>
<nav class="filters volunteer-filters" aria-label="স্বেচ্ছাসেবকের অবস্থা অনুযায়ী ফিল্টার">
<a href="volunteers.php<?= $search !== '' ? '?q=' . rawurlencode($search) : '' ?>" <?= $filter === '' ? 'aria-current="page" class="is-active"' : '' ?>>সব (<?= number_format($totalVolunteers) ?>)</a>
<?php foreach ($statuses as $s): ?><a href="volunteers.php?status=<?= rawurlencode($s) ?><?= $search !== '' ? '&amp;q=' . rawurlencode($search) : '' ?>" <?= $filter === $s ? 'aria-current="page" class="is-active"' : '' ?>><?= admin_escape(volunteer_status_label($s)) ?> (<?= number_format($statusCounts[$s]) ?>)</a><?php endforeach; ?>
</nav>
<div class="volunteer-table-scroll" role="region" aria-label="স্বেচ্ছাসেবকদের তথ্যের টেবিল; প্রয়োজনে আড়াআড়ি স্ক্রল করুন" tabindex="0"><table><caption class="volunteer-table-caption">স্বেচ্ছাসেবকদের যোগাযোগ, দক্ষতা ও অনুমোদনের তথ্য</caption><thead><tr><th scope="col">নাম ও যোগাযোগ</th><th scope="col">এলাকা</th><th scope="col">আগ্রহ / দক্ষতা</th><th scope="col">অবস্থা</th><th scope="col">নিবন্ধনের তারিখ</th><th scope="col">ব্যবস্থাপনা</th></tr></thead><tbody>
<?php foreach ($volunteers as $v): ?><tr><td><strong><?= admin_escape((string)$v['full_name']) ?></strong><br><span class="muted"><?= admin_escape((string)($v['phone'] ?? '')) ?> · <?= admin_escape((string)($v['email'] ?? '')) ?></span></td><td><?= admin_escape((string)($v['area'] ?? '—')) ?></td><td><?= admin_escape((string)($v['interests'] ?? '—')) ?></td><td><span class="volunteer-status volunteer-status-<?= admin_escape((string)$v['status']) ?>"><?= admin_escape(volunteer_status_label((string)$v['status'])) ?></span></td><td><?= admin_escape((string)$v['created_at']) ?></td><td><div class="volunteer-row-actions"><details><summary>তথ্য সম্পাদনা</summary><form method="post" class="volunteer-edit-form"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="volunteer_id" value="<?= (int)$v['id'] ?>"><label>নাম</label><input name="full_name" maxlength="180" required value="<?= admin_escape((string)$v['full_name']) ?>"><label>মোবাইল</label><input name="phone" maxlength="30" value="<?= admin_escape((string)($v['phone'] ?? '')) ?>"><label>ইমেইল</label><input name="email" type="email" maxlength="190" value="<?= admin_escape((string)($v['email'] ?? '')) ?>"><label>এলাকা</label><input name="area" maxlength="180" value="<?= admin_escape((string)($v['area'] ?? '')) ?>"><label>আগ্রহ / দক্ষতা</label><textarea name="interests" maxlength="500" rows="2"><?= admin_escape((string)($v['interests'] ?? '')) ?></textarea><button type="submit">তথ্য আপডেট</button></form></details><form class="status-form" method="post"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="volunteer_id" value="<?= (int)$v['id'] ?>"><select name="status" aria-label="<?= admin_escape((string)$v['full_name']) ?>-এর অবস্থা"><?php foreach ($statuses as $s): ?><option value="<?= admin_escape($s) ?>" <?= $v['status']===$s?'selected':'' ?>><?= admin_escape(volunteer_status_label($s)) ?></option><?php endforeach; ?></select><button type="submit">সেভ</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$volunteers): ?><tr><td colspan="6" class="volunteer-empty"><?= $search !== '' ? 'আপনার অনুসন্ধানের সাথে মেলে এমন স্বেচ্ছাসেবক পাওয়া যায়নি।' : 'এই ফিল্টারে কোনো স্বেচ্ছাসেবক পাওয়া যায়নি।' ?></td></tr><?php endif; ?>
</tbody></table></div><p class="muted volunteer-limit-note">নিরাপত্তা ও দ্রুত লোডিংয়ের জন্য সর্বশেষ ২০০টি মিল পাওয়া রেকর্ড দেখানো হচ্ছে। মোট ফলাফল: <?= number_format($resultCount) ?>।</p></section>
</main></body></html>