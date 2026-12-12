<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'audit.view');

$pdo = admin_pdo();
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$ready = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = DATABASE()
       AND table_name IN ('audit_log_chain', 'audit_chain_state')"
)->fetchColumn() === 2;
$status = 'not_ready';
$checked = 0;
$firstMismatch = null;
$storedLastId = null;
$storedLastHash = null;
$actualLastId = null;
$actualLastHash = null;
$integrityIssue = '';

if ($ready) {
    // Use one consistent InnoDB snapshot so concurrent audit writes do not
    // produce a false mismatch between separately executed SELECT statements.
    $pdo->beginTransaction();
    try {
    $state = $pdo->query('SELECT last_audit_log_id, last_hash FROM audit_chain_state WHERE id = 1')->fetch();
    if (!$state) {
        $status = 'mismatch';
        $integrityIssue = 'Audit chain state row is missing.';
    } else {
        $storedLastId = $state['last_audit_log_id'] === null ? null : (int) $state['last_audit_log_id'];
        $storedLastHash = $state['last_hash'] === null ? null : (string) $state['last_hash'];
        $previousHash = str_repeat('0', 64);
        $rows = $pdo->query(
            'SELECT l.*, c.previous_hash, c.entry_hash
             FROM audit_logs l
             LEFT JOIN audit_log_chain c ON c.audit_log_id = l.id
             ORDER BY l.id ASC'
        );
        while ($row = $rows->fetch()) {
            $checked++;
            $id = (int) $row['id'];
            $expectedHash = hash('sha256', $previousHash . "\n" . admin_audit_hash_payload($row));
            if ($row['entry_hash'] === null || $row['previous_hash'] === null
                || !hash_equals($previousHash, (string) $row['previous_hash'])
                || !hash_equals($expectedHash, (string) $row['entry_hash'])) {
                if ($firstMismatch === null) $firstMismatch = $id;
            }
            $previousHash = $row['entry_hash'] === null ? $expectedHash : (string) $row['entry_hash'];
            $actualLastId = $id;
            $actualLastHash = $previousHash;
        }
        $chainCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_log_chain')->fetchColumn();
        $logCount = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
        if ($firstMismatch !== null || $chainCount !== $logCount
            || $storedLastId !== $actualLastId
            || (($storedLastHash === null) !== ($actualLastHash === null))
            || ($storedLastHash !== null && $actualLastHash !== null
                && !hash_equals($storedLastHash, $actualLastHash))) {
            $status = 'mismatch';
            if ($firstMismatch !== null) {
                $integrityIssue = 'Hash mismatch at audit record ID ' . $firstMismatch . '.';
            } elseif ($chainCount !== $logCount) {
                $integrityIssue = 'Audit log and chain row counts differ.';
            } else {
                $integrityIssue = 'Stored chain checkpoint does not match the verified final record.';
            }
        } else {
            $status = 'ok';
        }
    }
    $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
function audit_integrity_e($value): string
{
    return admin_escape((string) ($value ?? '—'));
}
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>অডিট অখণ্ডতা যাচাই | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<style>
body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}
.wrap{width:min(900px,calc(100% - 30px));margin:28px auto}
.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:22px}
h1{font-size:24px;margin:0 0 10px}.muted{color:#68796f;line-height:1.7}
.status{padding:13px 15px;border-radius:10px;margin:18px 0;font-weight:700}
.ok{background:#e8f5ec;color:#17643a}.bad{background:#fff0ed;color:#9c3024}.wait{background:#fff6df;color:#76520a}
a{color:#176344;font-weight:700}
</style>
</head>
<body class="admin-module-page"><?php admin_render_header($user, 'অডিট অখণ্ডতা যাচাই', 'audit-integrity'); ?><main class="wrap"><section class="panel">
<h1>অডিট লগের অখণ্ডতা যাচাই</h1>
<p class="muted">এই পরীক্ষা সংরক্ষিত অডিট রেকর্ডের SHA-256 hash chain, আগের রেকর্ডের hash এবং chain state মিলিয়ে দেখে। এটি কোনো রেকর্ড পরিবর্তন করে না।</p>
<?php if (!$ready): ?>
<div class="status wait">Migration 019 এখনো প্রয়োগ হয়নি। ডেটাবেজ আপডেটের পর আবার যাচাই করুন।</div>
<?php elseif ($status === 'ok'): ?>
<div class="status ok">Hash chain যাচাই সফল। পরীক্ষিত রেকর্ডে অমিল পাওয়া যায়নি।</div>
<?php else: ?>
<div class="status bad">Hash chain-এ অমিল বা অসম্পূর্ণতা পাওয়া গেছে। <?= audit_integrity_e($integrityIssue !== '' ? $integrityIssue : 'অজানা যাচাই সমস্যা।') ?></div>
<?php endif; ?>
<p>পরীক্ষিত রেকর্ড: <strong><?= number_format($checked) ?></strong></p>
<p>সর্বশেষ সংরক্ষিত ID: <strong><?= audit_integrity_e($storedLastId) ?></strong></p>
<p class="muted">সতর্কতা: Hash chain পরিবর্তন শনাক্ত করতে সহায়তা করে; একই ডেটাবেজে পূর্ণ প্রশাসনিক অধিকার থাকা ব্যক্তি chain পুনর্গঠন করতে পারেন। শক্তিশালী প্রমাণের জন্য hash checkpoint আলাদা, নিয়ন্ত্রিত external storage-এ সংরক্ষণ করতে হবে।</p>
<p><a href="audit-logs.php">← অডিট লগে ফিরে যান</a> · <a href="dashboard.php">ড্যাশবোর্ড</a></p>
</section></main></body></html>
