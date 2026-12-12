<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();

if (!in_array((string) $user['role'], ['super_admin', 'admin'], true)) {
    http_response_code(403);
    exit('এই বিভাগ ব্যবহারের অনুমতি নেই।');
}

$pdo = admin_pdo();
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? min($page, 10000) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

$total = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$stmt = $pdo->prepare(
    'SELECT l.id, l.action, l.entity_type, l.entity_id, l.ip_address, l.created_at,
            u.name AS admin_name, u.email AS admin_email
     FROM audit_logs l
     LEFT JOIN admin_users u ON u.id = l.admin_user_id
     ORDER BY l.id DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

function audit_e($value): string
{
    return admin_escape((string) ($value ?? '—'));
}
function audit_action_label(string $action): string
{
    $labels = [
        'admin_login' => 'প্রশাসক লগইন',
        'admin_logout' => 'প্রশাসক লগআউট',
        'member_created' => 'সদস্য যুক্ত',
        'member_status_changed' => 'সদস্যের অবস্থা পরিবর্তন',
        'volunteer_created' => 'স্বেচ্ছাসেবক যুক্ত',
        'volunteer_status_changed' => 'স্বেচ্ছাসেবকের অবস্থা পরিবর্তন',
        'news_created' => 'সংবাদ তৈরি',
        'activity_created' => 'কার্যক্রম তৈরি',
        'page_created' => 'পেজ তৈরি',
        'page_updated' => 'পেজ সম্পাদনা',
    ];
    return $labels[$action] ?? $action;
}
$pages = max(1, (int) ceil($total / $perPage));
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>অডিট লগ | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}
.wrap{width:min(1150px,calc(100% - 30px));margin:auto}header{background:#103b31;color:#fff;padding:17px 0}
header a{color:#fff;text-decoration:none;float:right}main{padding:26px 0 50px}h1{font-size:25px;margin:0 0 8px}
.muted{color:#718078;font-size:14px}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:18px;margin-top:18px}
.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{text-align:left;padding:12px;border-bottom:1px solid #edf1ec;font-size:14px;vertical-align:top}th{background:#f8faf6;color:#65766b}
.pager{display:flex;justify-content:space-between;gap:12px;align-items:center;margin-top:16px}.pager a{color:#176344;font-weight:700;text-decoration:none}
code{font-size:12px;color:#526b5e}
@media(max-width:600px){.panel{padding:12px}h1{font-size:22px}}
</style>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified2">
</head>
<body>
<header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · নিরাপত্তা অডিট লগ</strong><a href="audit-integrity.php">অখণ্ডতা যাচাই</a> · <a href="dashboard.php">ড্যাশবোর্ড</a></div></header>
<main class="wrap">
<h1>প্রশাসনিক কার্যক্রমের রেকর্ড</h1>
<p class="muted">মোট <?= number_format($total) ?>টি রেকর্ড; প্রতি পৃষ্ঠায় সর্বোচ্চ ৫০টি। শুধু Super Admin ও Admin দেখতে পারবেন।</p>
<section class="panel"><div class="table-wrap"><table>
<thead><tr><th>সময়</th><th>ব্যবহারকারী</th><th>কার্যক্রম</th><th>বিষয়</th><th>আইপি</th></tr></thead><tbody>
<?php foreach ($logs as $log): ?>
<tr>
<td><?= audit_e($log['created_at']) ?></td>
<td><strong><?= audit_e($log['admin_name']) ?></strong><br><span class="muted"><?= audit_e($log['admin_email']) ?></span></td>
<td><?= audit_e(audit_action_label((string) $log['action'])) ?></td>
<td><?= audit_e($log['entity_type']) ?><?= $log['entity_id'] ? ' #' . (int) $log['entity_id'] : '' ?></td>
<td><code><?= audit_e($log['ip_address']) ?></code></td>
</tr>
<?php endforeach; ?>
<?php if (!$logs): ?><tr><td colspan="5">এখনো কোনো অডিট রেকর্ড নেই।</td></tr><?php endif; ?>
</tbody></table></div>
<div class="pager"><span class="muted">পৃষ্ঠা <?= number_format($page) ?> / <?= number_format($pages) ?></span><span><?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">← আগের</a><?php endif; ?> <?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">পরের →</a><?php endif; ?></span></div>
</section>
</main></body></html>
