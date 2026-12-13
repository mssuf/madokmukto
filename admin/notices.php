<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'content.manage');
$pdo = admin_pdo();
$error = '';
$success = '';

$tableCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'notices'");
$tableCheck->execute();
$noticeTableReady = (int) $tableCheck->fetchColumn() > 0;

if ($noticeTableReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        try {
            $pdo->beginTransaction();
            $action = (string) ($_POST['action'] ?? 'save');
            $id = (int) ($_POST['id'] ?? 0);
            if ($action === 'delete') {
                if ($id < 1) throw new InvalidArgumentException('নোটিশ নির্বাচন সঠিক নয়।');
                $stmt = $pdo->prepare('DELETE FROM notices WHERE id = ?');
                $stmt->execute([$id]);
                if (!$stmt->rowCount()) throw new InvalidArgumentException('নোটিশটি পাওয়া যায়নি।');
                admin_audit_required($pdo, (int) $user['id'], 'notice_deleted', 'notice', $id);
                $success = 'নোটিশ মুছে ফেলা হয়েছে।';
            } else {
                $title = trim((string) ($_POST['title_bn'] ?? ''));
                $titleEn = trim((string) ($_POST['title_en'] ?? ''));
                $body = trim((string) ($_POST['body_bn'] ?? ''));
                $bodyEn = trim((string) ($_POST['body_en'] ?? ''));
                $status = (string) ($_POST['status'] ?? 'draft');
                if ($title === '' || $body === '' || mb_strlen($title) > 255 || mb_strlen($titleEn) > 255
                    || mb_strlen($body) > 100000 || mb_strlen($bodyEn) > 100000
                    || !in_array($status, ['draft', 'published', 'archived'], true)) {
                    throw new InvalidArgumentException('বাংলা শিরোনাম ও বিবরণ আবশ্যক। তথ্যের দৈর্ঘ্য বা প্রকাশনার অবস্থা যাচাই করুন।');
                }
                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE notices SET title_bn=?, title_en=?, body_bn=?, body_en=?, status=?,
                        published_at=CASE WHEN ?='published' THEN COALESCE(published_at,NOW()) ELSE published_at END WHERE id=?");
                    $stmt->execute([$title, $titleEn ?: null, $body, $bodyEn ?: null, $status, $status, $id]);
                    $check = $pdo->prepare('SELECT id FROM notices WHERE id = ?');
                    $check->execute([$id]);
                    if (!$check->fetch()) throw new InvalidArgumentException('সম্পাদনার নোটিশটি পাওয়া যায়নি।');
                    admin_audit_required($pdo, (int) $user['id'], 'notice_updated', 'notice', $id);
                    $success = 'নোটিশ আপডেট হয়েছে।';
                } else {
                    $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
                    $stmt = $pdo->prepare('INSERT INTO notices (title_bn,title_en,body_bn,body_en,status,published_at,created_by) VALUES (?,?,?,?,?,?,?)');
                    $stmt->execute([$title, $titleEn ?: null, $body, $bodyEn ?: null, $status, $publishedAt, (int) $user['id']]);
                    $id = (int) $pdo->lastInsertId();
                    admin_audit_required($pdo, (int) $user['id'], 'notice_created', 'notice', $id);
                    $success = 'নতুন নোটিশ তৈরি হয়েছে।';
                }
            }
            $pdo->commit();
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin notices module failed: ' . $exception->getMessage());
            $error = 'নোটিশ সংরক্ষণ করা যায়নি। সার্ভার লগ পরীক্ষা করুন।';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') {
    header('Location: notices.php?saved=1');
    exit;
}
if (isset($_GET['saved']) && $_GET['saved'] === '1') $success = 'নোটিশের পরিবর্তন সংরক্ষণ করা হয়েছে।';

$edit = null;
$editId = (int) ($_GET['edit'] ?? 0);
if ($noticeTableReady && $editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM notices WHERE id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
if (!in_array($statusFilter, ['', 'draft', 'published', 'archived'], true)) $statusFilter = '';
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 20;
$rows = [];
$totalRows = 0;
if ($noticeTableReady) {
    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = '(title_bn LIKE :q1 OR title_en LIKE :q2 OR body_bn LIKE :q3)';
        $params['q1'] = '%' . $search . '%';
        $params['q2'] = '%' . $search . '%';
        $params['q3'] = '%' . $search . '%';
    }
    if ($statusFilter !== '') {
        $where[] = 'status = :status';
        $params['status'] = $statusFilter;
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM notices' . $whereSql);
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $stmt = $pdo->prepare('SELECT id,title_bn,status,published_at,updated_at FROM notices' . $whereSql . ' ORDER BY updated_at DESC,id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $totalPages = 1;
}
function notice_escape($value): string { return admin_escape((string) ($value ?? '')); }
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>নোটিশ ব্যবস্থাপনা | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-notices.css?v=20261213-notices1">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
</head>
<body class="admin-module-page admin-notices-page">
<?php admin_render_header($user, 'নোটিশ ব্যবস্থাপনা', 'notices'); ?>
<main id="admin-main-content" class="notice-wrap" tabindex="-1">
<div class="notice-page-heading"><div><span class="notice-eyebrow">FOUNDATION ANNOUNCEMENTS</span><h1>নোটিশ ও ঘোষণা ব্যবস্থাপনা</h1><p>প্রতিষ্ঠানের গুরুত্বপূর্ণ ঘোষণা তৈরি, প্রকাশ ও আর্কাইভ করুন।</p></div><span class="notice-heading-mark" aria-hidden="true">▤</span></div>
<?php if ($error !== ''): ?><div class="notice-message notice-error" role="alert"><?= notice_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="notice-message notice-success" role="status"><?= notice_escape($success) ?></div><?php endif; ?>
<?php if (!$noticeTableReady): ?>
<section class="notice-panel notice-migration"><h2>ডেটাবেজ আপডেট প্রয়োজন</h2><p>নোটিশ মডিউল চালু করতে Migration 021 প্রয়োগ করতে হবে। বিদ্যমান ডেটা অক্ষত থাকবে।</p><a class="notice-button" href="database-update.php">ডেটাবেজ আপডেট খুলুন</a></section>
<?php else: ?>
<section class="notice-panel">
<div class="notice-panel-heading"><div><span class="notice-eyebrow">NOTICE EDITOR</span><h2><?= $edit ? 'নোটিশ সম্পাদনা' : 'নতুন নোটিশ তৈরি' ?></h2></div><a class="notice-secondary-button" href="notices.php">ফর্ম রিসেট</a></div>
<form method="post" action="notices.php" class="notice-form">
<input type="hidden" name="csrf" value="<?= notice_escape(admin_csrf_token()) ?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
<div class="notice-form-grid">
<div><label for="notice-title-bn">বাংলা শিরোনাম <span>*</span></label><input id="notice-title-bn" name="title_bn" maxlength="255" required value="<?= notice_escape($edit['title_bn'] ?? '') ?>"></div>
<div><label for="notice-title-en">English title</label><input id="notice-title-en" name="title_en" maxlength="255" value="<?= notice_escape($edit['title_en'] ?? '') ?>"></div>
<div class="notice-field-wide"><label for="notice-body-bn">বাংলা বিবরণ <span>*</span></label><textarea id="notice-body-bn" name="body_bn" maxlength="100000" rows="5" required><?= notice_escape($edit['body_bn'] ?? '') ?></textarea></div>
<div class="notice-field-wide"><label for="notice-body-en">English details</label><textarea id="notice-body-en" name="body_en" maxlength="100000" rows="4"><?= notice_escape($edit['body_en'] ?? '') ?></textarea></div>
<div><label for="notice-status">প্রকাশনার অবস্থা</label><select id="notice-status" name="status"><option value="draft" <?= ($edit['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>খসড়া</option><option value="published" <?= ($edit['status'] ?? '') === 'published' ? 'selected' : '' ?>>প্রকাশিত</option><option value="archived" <?= ($edit['status'] ?? '') === 'archived' ? 'selected' : '' ?>>আর্কাইভ</option></select></div>
</div>
<div class="notice-form-actions"><button class="notice-button" type="submit"><?= $edit ? 'পরিবর্তন সংরক্ষণ' : 'নোটিশ তৈরি করুন' ?></button><a class="notice-secondary-button" href="notices.php">বাতিল</a></div>
</form></section>
<section class="notice-panel">
<div class="notice-panel-heading"><div><span class="notice-eyebrow">MANAGE RECORDS</span><h2>নোটিশ তালিকা</h2></div><span class="notice-total"><?= number_format($totalRows) ?>টি রেকর্ড</span></div>
<form class="notice-filters" method="get" action="notices.php">
<label class="sr-only" for="notice-search">নোটিশ খুঁজুন</label><input id="notice-search" type="search" name="q" value="<?= notice_escape($search) ?>" placeholder="শিরোনাম বা বিবরণ দিয়ে খুঁজুন">
<label class="sr-only" for="notice-status-filter">অবস্থা</label><select id="notice-status-filter" name="status"><option value="">সব অবস্থা</option><option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>খসড়া</option><option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>প্রকাশিত</option><option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>আর্কাইভ</option></select>
<button class="notice-secondary-button" type="submit">ফিল্টার</button></form>
<div class="notice-table-wrap"><table class="notice-table"><thead><tr><th>শিরোনাম</th><th>অবস্থা</th><th>প্রকাশের তারিখ</th><th>সর্বশেষ আপডেট</th><th>ব্যবস্থা</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td data-label="শিরোনাম"><strong><?= notice_escape($row['title_bn']) ?></strong></td><td data-label="অবস্থা"><span class="notice-status status-<?= notice_escape($row['status']) ?>"><?= $row['status'] === 'published' ? 'প্রকাশিত' : ($row['status'] === 'archived' ? 'আর্কাইভ' : 'খসড়া') ?></span></td><td data-label="প্রকাশের তারিখ"><?= notice_escape($row['published_at'] ?: '—') ?></td><td data-label="সর্বশেষ আপডেট"><?= notice_escape($row['updated_at']) ?></td><td data-label="ব্যবস্থা"><div class="notice-row-actions"><a href="?edit=<?= (int) $row['id'] ?>">সম্পাদনা</a><form method="post" action="notices.php" onsubmit="return confirm('এই নোটিশটি স্থায়ীভাবে মুছে ফেলবেন?')"><input type="hidden" name="csrf" value="<?= notice_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button type="submit">মুছুন</button></form></div></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="notice-empty">কোনো নোটিশ পাওয়া যায়নি।</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($totalPages > 1): ?><nav class="notice-pagination" aria-label="নোটিশ পৃষ্ঠা"><span>পৃষ্ঠা <?= $page ?> / <?= $totalPages ?></span><?php if ($page > 1): ?><a href="?<?= http_build_query(['q'=>$search,'status'=>$statusFilter,'p'=>$page-1]) ?>">আগের</a><?php endif; ?><?php if ($page < $totalPages): ?><a href="?<?= http_build_query(['q'=>$search,'status'=>$statusFilter,'p'=>$page+1]) ?>">পরের</a><?php endif; ?></nav><?php endif; ?>
</section>
<?php endif; ?>
</main></body></html>
