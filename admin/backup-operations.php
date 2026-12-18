<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/backup_operations.php';

$user = admin_require_login();
admin_require_permission($user, 'backup.manage');
$pdo = admin_pdo();
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$error = '';
$success = '';
$bnLength = static function (string $value): int {
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    $count = preg_match_all('/./us', $value);
    if ($count === false) throw new InvalidArgumentException('অবৈধ UTF-8 লেখা।');
    return $count;
};
$parseDateTime = static function ($value): string {
    $value = trim((string) $value);
    $date = DateTime::createFromFormat('!Y-m-d\TH:i', $value);
    $errors = DateTime::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
        throw new InvalidArgumentException('তারিখ ও সময় সঠিকভাবে দিন।');
    }
    return $date->format('Y-m-d H:i:00');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        try {
            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'record_backup') {
                $type = (string) ($_POST['backup_type'] ?? '');
                $storage = (string) ($_POST['storage_location'] ?? '');
                if (!in_array($type, ['full','database','files'], true)
                    || !in_array($storage, ['hosting_control_panel','encrypted_offsite','other_private'], true)) {
                    throw new InvalidArgumentException('Backup type বা storage location সঠিক নয়।');
                }
                $coverage = [
                    'includes_database' => isset($_POST['includes_database']) ? 1 : 0,
                    'includes_application_files' => isset($_POST['includes_application_files']) ? 1 : 0,
                    'includes_uploads' => isset($_POST['includes_uploads']) ? 1 : 0,
                    'includes_private_evidence' => isset($_POST['includes_private_evidence']) ? 1 : 0,
                    'includes_server_config' => isset($_POST['includes_server_config']) ? 1 : 0,
                ];
                if (!in_array(1, $coverage, true)) throw new InvalidArgumentException('Backup coverage-এর অন্তত একটি অংশ নির্বাচন করুন।');
                $sizeRaw = trim((string) ($_POST['archive_size_bytes'] ?? ''));
                $size = $sizeRaw === '' ? null : filter_var($sizeRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($sizeRaw !== '' && $size === false) throw new InvalidArgumentException('Archive size অবশ্যই ধনাত্মক পূর্ণসংখ্যা হতে হবে।');
                $checksum = strtolower(trim((string) ($_POST['checksum_sha256'] ?? '')));
                if ($checksum !== '' && !preg_match('/^[a-f0-9]{64}$/', $checksum)) throw new InvalidArgumentException('SHA-256 checksum ৬৪ অক্ষরের hexadecimal হতে হবে।');
                $completedAt = $parseDateTime($_POST['completed_at'] ?? '');
                $retention = trim((string) ($_POST['retention_until'] ?? ''));
                if ($retention !== '') {
                    $retentionDate = DateTime::createFromFormat('!Y-m-d', $retention);
                    if (!$retentionDate || $retentionDate->format('Y-m-d') !== $retention) throw new InvalidArgumentException('Retention date সঠিক নয়।');
                } else $retention = null;
                $notes = trim((string) ($_POST['operator_notes'] ?? ''));
                if ($bnLength($notes) > 1000) throw new InvalidArgumentException('নোট সর্বোচ্চ ১০০০ অক্ষর হতে পারবে।');
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO backup_operations
                     (backup_type,storage_location,includes_database,includes_application_files,includes_uploads,
                      includes_private_evidence,includes_server_config,is_encrypted,is_offsite,archive_size_bytes,
                      checksum_sha256,completed_at,retention_until,status,operator_notes,created_by)
                     VALUES (:type,:storage,:db,:files,:uploads,:evidence,:config,:encrypted,:offsite,:size,:checksum,:completed,:retention,\'recorded\',:notes,:admin)'
                );
                $stmt->execute([
                    'type'=>$type,'storage'=>$storage,'db'=>$coverage['includes_database'],
                    'files'=>$coverage['includes_application_files'],'uploads'=>$coverage['includes_uploads'],
                    'evidence'=>$coverage['includes_private_evidence'],'config'=>$coverage['includes_server_config'],
                    'encrypted'=>isset($_POST['is_encrypted'])?1:0,'offsite'=>isset($_POST['is_offsite'])?1:0,
                    'size'=>$size === false ? null : $size,'checksum'=>$checksum === '' ? null : $checksum,
                    'completed'=>$completedAt,'retention'=>$retention,'notes'=>$notes === '' ? null : $notes,'admin'=>(int)$user['id']
                ]);
                $id = (int) $pdo->lastInsertId();
                admin_audit_required($pdo,(int)$user['id'],'backup_inventory_recorded','backup_operations',$id);
                $pdo->commit();
                header('Location: backup-operations.php?saved=recorded');
                exit;
            } elseif ($action === 'verify_backup' || $action === 'mark_failed') {
                $id = filter_var($_POST['backup_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                if (!$id) throw new InvalidArgumentException('Backup record নির্বাচন সঠিক নয়।');
                $pdo->beginTransaction();
                $lock = $pdo->prepare('SELECT * FROM backup_operations WHERE id=:id FOR UPDATE');
                $lock->execute(['id'=>$id]);
                $backup = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$backup || $backup['status'] !== 'recorded') throw new InvalidArgumentException('শুধু Recorded backup-এর verification status পরিবর্তন করা যাবে।');
                if ($action === 'verify_backup') {
                    $complete = backup_ops_has_required_coverage($backup);
                    if (!$complete || !(int)$backup['is_encrypted'] || !(int)$backup['is_offsite']
                        || (int)$backup['archive_size_bytes'] < 1 || !preg_match('/^[a-f0-9]{64}$/', (string)$backup['checksum_sha256'])) {
                        throw new InvalidArgumentException('নির্বাচিত Backup type-এর প্রয়োজনীয় coverage, encryption, offsite copy, archive size এবং SHA-256 checksum পূরণ করতে হবে।');
                    }
                    $newStatus = 'verified';
                    $auditAction = 'backup_inventory_verified';
                } else {
                    $newStatus = 'failed';
                    $auditAction = 'backup_inventory_marked_failed';
                }
                $update = $pdo->prepare('UPDATE backup_operations SET status=:status WHERE id=:id AND status=\'recorded\'');
                $update->execute(['status'=>$newStatus,'id'=>$id]);
                if ($update->rowCount() !== 1) throw new RuntimeException('Backup status concurrency check failed.');
                admin_audit_required($pdo,(int)$user['id'],$auditAction,'backup_operations',(int)$id);
                $pdo->commit();
                header('Location: backup-operations.php?saved=' . $newStatus);
                exit;
            } elseif ($action === 'record_restore_test') {
                $backupId = filter_var($_POST['backup_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                $result = (string) ($_POST['result'] ?? '');
                $environment = (string) ($_POST['environment_type'] ?? '');
                $testedAt = $parseDateTime($_POST['tested_at'] ?? '');
                $summary = trim((string) ($_POST['test_summary'] ?? ''));
                if (!$backupId || !in_array($result,['passed','failed'],true) || $environment !== 'isolated_staging'
                    || $summary === '' || $bnLength($summary) > 1000) {
                    throw new InvalidArgumentException('Restore test-এর backup, isolated staging, result ও সর্বোচ্চ ১০০০ অক্ষরের সারাংশ সঠিকভাবে দিন।');
                }
                $pdo->beginTransaction();
                $check = $pdo->prepare('SELECT backup_type,includes_database,includes_application_files,includes_uploads,includes_private_evidence,includes_server_config,status FROM backup_operations WHERE id=:id FOR UPDATE');
                $check->execute(['id'=>$backupId]);
                $backup = $check->fetch(PDO::FETCH_ASSOC);
                if (!$backup || $backup['status'] !== 'verified'
                    || !backup_ops_has_required_coverage($backup)
                    || $backup['backup_type'] !== 'full') {
                    throw new InvalidArgumentException('শুধু সম্পূর্ণ coverage-সহ Verified Full account backup-এর restore rehearsal নথিভুক্ত করা যাবে। Database-only ও Files-only record recovery set নয়।');
                }
                $insert = $pdo->prepare('INSERT INTO backup_restore_tests (backup_id,environment_type,result,tested_at,test_summary,tested_by) VALUES (:backup,\'isolated_staging\',:result,:tested,:summary,:admin)');
                $insert->execute(['backup'=>$backupId,'result'=>$result,'tested'=>$testedAt,'summary'=>$summary,'admin'=>(int)$user['id']]);
                $testId = (int)$pdo->lastInsertId();
                admin_audit_required($pdo,(int)$user['id'],'backup_restore_test_recorded','backup_restore_tests',$testId);
                $pdo->commit();
                header('Location: backup-operations.php?saved=restore_test');
                exit;
            } else {
                throw new InvalidArgumentException('অনুমোদিত action পাওয়া যায়নি।');
            }
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Backup operations action failed: ' . $exception->getMessage());
            $error = 'Backup record সংরক্ষণ করা যায়নি। সার্ভার লগ পরীক্ষা করুন।';
        }
    }
}

$saved = (string) ($_GET['saved'] ?? '');
if (in_array($saved,['recorded','verified','failed','restore_test'],true)) {
    $success = ['recorded'=>'Backup record সংরক্ষিত হয়েছে; এটি এখনো যাচাইকৃত নয়।','verified'=>'Operator-এর পূরণ করা metadata checklist অনুযায়ী Verified হিসেবে চিহ্নিত হয়েছে; archive integrity আলাদাভাবে পরীক্ষা করা হয়নি।','failed'=>'Backup record Failed হিসেবে চিহ্নিত হয়েছে।','restore_test'=>'Isolated restore-test evidence সংরক্ষিত হয়েছে।'][$saved];
}
$records = $pdo->query(
    'SELECT b.*,u.name AS operator_name,
       (SELECT COUNT(*) FROM backup_restore_tests t WHERE t.backup_id=b.id) AS restore_test_count,
       (SELECT MAX(t.tested_at) FROM backup_restore_tests t WHERE t.backup_id=b.id) AS last_restore_test,
       (SELECT t.result FROM backup_restore_tests t WHERE t.backup_id=b.id ORDER BY t.tested_at DESC, t.id DESC LIMIT 1) AS last_restore_result
     FROM backup_operations b LEFT JOIN admin_users u ON u.id=b.created_by
     ORDER BY b.id DESC LIMIT 100'
)->fetchAll(PDO::FETCH_ASSOC);
$verifiedBackups = $pdo->query("SELECT id,backup_type,completed_at FROM backup_operations WHERE status='verified' AND backup_type='full' AND includes_database=1 AND includes_application_files=1 AND includes_uploads=1 AND includes_private_evidence=1 AND includes_server_config=1 ORDER BY id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
$restoreTests = $pdo->query(
    'SELECT t.*,b.backup_type,b.completed_at AS backup_completed_at,u.name AS tester_name
     FROM backup_restore_tests t JOIN backup_operations b ON b.id=t.backup_id
     LEFT JOIN admin_users u ON u.id=t.tested_by ORDER BY t.id DESC LIMIT 100'
)->fetchAll(PDO::FETCH_ASSOC);
$countSummary = $pdo->query("SELECT status,COUNT(*) AS total FROM backup_operations GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

function backup_ops_e($value): string { return admin_escape((string)($value ?? '—')); }
function backup_ops_checked($value): string { return (int)$value === 1 ? 'হ্যাঁ' : 'না'; }
?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Backup ও Restore | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="stylesheet" href="../assets/css/admin-backup-operations.css?v=20261214-backup1"></head>
<body class="admin-module-page">
<?php admin_render_header($user,'Backup ও Restore','backup-operations'); ?>
<main id="admin-main-content" class="wrap backup-page" tabindex="-1">
<section class="backup-intro"><span class="eyebrow">OPERATIONAL RESILIENCE</span><h1>Backup ও Restore Management</h1>
<p>Backup inventory, coverage, retention এবং isolated restore-test evidence পরিচালনা করুন। এই মডিউল HostNin backup job চালায় না, archive আপলোড/ডাউনলোড বা checksum পুনর্গণনা করে না এবং কোনো backup মুছে ফেলে না।</p>
<div class="backup-warning"><strong>গুরুত্বপূর্ণ:</strong> শুধু record তৈরি করলেই backup সম্পন্ন বা recoverable প্রমাণিত হয় না। HostNin control panel-এ বাস্তব backup তৈরি এবং আলাদা staging database/site-এ restore পরীক্ষা করতে হবে।</div></section>
<?php if($error!==''): ?><div class="backup-alert error" role="alert"><?=backup_ops_e($error)?></div><?php endif; ?>
<?php if($success!==''): ?><div class="backup-alert success" role="status"><?=backup_ops_e($success)?></div><?php endif; ?>
<section class="backup-stats">
<article><span>Recorded</span><strong><?=number_format((int)($countSummary['recorded']??0))?></strong></article>
<article><span>Verified</span><strong><?=number_format((int)($countSummary['verified']??0))?></strong></article>
<article><span>Failed</span><strong><?=number_format((int)($countSummary['failed']??0))?></strong></article>
</section>
<section class="backup-card"><div class="backup-card-head"><span aria-hidden="true">＋</span><div><h2>Backup record যুক্ত করুন</h2><p>HostNin বা অনুমোদিত offsite storage-এ তৈরি backup-এর তথ্য নথিভুক্ত করুন।</p></div></div>
<form method="post" class="backup-form"><input type="hidden" name="csrf" value="<?=backup_ops_e(admin_csrf_token())?>"><input type="hidden" name="action" value="record_backup">
<div class="backup-grid">
<label>Backup type<select name="backup_type" required><option value="full">Full account backup</option><option value="database">Database only</option><option value="files">Files only</option></select></label>
<label>Storage location<select name="storage_location" required><option value="hosting_control_panel">HostNin control panel</option><option value="encrypted_offsite">Encrypted offsite</option><option value="other_private">Other private storage</option></select></label>
<label>Backup completed at<input type="datetime-local" name="completed_at" required></label>
<label>Retention until<input type="date" name="retention_until"></label>
<label>Archive size (bytes)<input type="number" name="archive_size_bytes" min="1" step="1"></label>
<label>SHA-256 checksum<input type="text" name="checksum_sha256" minlength="64" maxlength="64" pattern="[a-fA-F0-9]{64}" autocomplete="off"></label>
</div>
<fieldset><legend>Backup coverage</legend><div class="backup-checks">
<label><input type="checkbox" name="includes_database" value="1"> MySQL database</label>
<label><input type="checkbox" name="includes_application_files" value="1"> Application files</label>
<label><input type="checkbox" name="includes_uploads" value="1"> Public uploads / media</label>
<label><input type="checkbox" name="includes_private_evidence" value="1"> Private evidence storage</label>
<label><input type="checkbox" name="includes_server_config" value="1"> Server-only config</label>
<label><input type="checkbox" name="is_encrypted" value="1"> Encrypted archive</label>
<label><input type="checkbox" name="is_offsite" value="1"> Separate offsite copy</label>
</div></fieldset>
<label class="backup-notes">Operator notes<textarea name="operator_notes" maxlength="1000" rows="3"></textarea></label>
<div class="backup-actions"><button type="submit">Backup record সংরক্ষণ</button><span>প্রাথমিক অবস্থা Recorded থাকবে; Verified মানে operator attestation, archive integrity নয়।</span></div>
</form></section>
<section class="backup-card"><div class="backup-card-head"><span aria-hidden="true">↻</span><div><h2>Restore rehearsal record</h2><p>শুধু Verified backup-এর isolated staging restore test নথিভুক্ত করুন। Production restore এখানে নেই।</p></div></div>
<form method="post" class="backup-form"><input type="hidden" name="csrf" value="<?=backup_ops_e(admin_csrf_token())?>"><input type="hidden" name="action" value="record_restore_test">
<div class="backup-grid">
<label>Verified backup<select name="backup_id" required><option value="">Backup নির্বাচন করুন</option><?php foreach($verifiedBackups as $backup): ?><option value="<?=(int)$backup['id']?>">#<?=(int)$backup['id']?> · <?=backup_ops_e($backup['backup_type'])?> · <?=backup_ops_e($backup['completed_at'])?></option><?php endforeach; ?></select></label>
<label>Environment<select name="environment_type"><option value="isolated_staging">Isolated staging only</option></select></label>
<label>Tested at<input type="datetime-local" name="tested_at" required></label>
<label>Result<select name="result" required><option value="passed">Passed</option><option value="failed">Failed</option></select></label>
</div>
<label class="backup-notes">Restore test summary<textarea name="test_summary" maxlength="1000" rows="3" required></textarea></label>
<div class="backup-actions"><button type="submit">Restore test সংরক্ষণ</button><span>এই রেকর্ড বাস্তব restore প্রক্রিয়ার বিকল্প নয়।</span></div>
</form></section>
<section class="backup-card"><div class="backup-card-head"><span aria-hidden="true">▤</span><div><h2>Backup inventory</h2><p>সর্বশেষ ১০০টি record; immutable history—কোনো delete বা archive purge action নেই।</p></div></div>
<div class="backup-table-wrap"><table><thead><tr><th>ID / Type</th><th>Completed</th><th>Coverage</th><th>Security</th><th>Retention</th><th>Status / Action</th></tr></thead><tbody>
<?php foreach($records as $record): ?>
<tr><td>#<?=(int)$record['id']?> · <?=backup_ops_e($record['backup_type'])?><small><?=backup_ops_e($record['storage_location'])?></small></td>
<td><?=backup_ops_e($record['completed_at'])?><small><?=number_format((int)($record['archive_size_bytes']??0))?> bytes</small></td>
<td><?=backup_ops_checked($record['includes_database'])?> DB · <?=backup_ops_checked($record['includes_application_files'])?> Files<br><?=backup_ops_checked($record['includes_uploads'])?> Uploads · <?=backup_ops_checked($record['includes_private_evidence'])?> Evidence<br><?=backup_ops_checked($record['includes_server_config'])?> Config</td>
<td>Encrypted: <?=backup_ops_checked($record['is_encrypted'])?><br>Offsite: <?=backup_ops_checked($record['is_offsite'])?><small>SHA-256: <?=backup_ops_e($record['checksum_sha256'] ? substr($record['checksum_sha256'],0,12).'…' : 'not recorded')?></small></td>
<td><?=backup_ops_e($record['retention_until']??'—')?></td><td><strong><?=backup_ops_e($record['status'])?></strong><small>Restore tests: <?=number_format((int)$record['restore_test_count'])?> · <?=backup_ops_e($record['last_restore_result']??'none')?></small>
<?php if($record['status']==='recorded'): ?><form method="post" class="backup-inline"><input type="hidden" name="csrf" value="<?=backup_ops_e(admin_csrf_token())?>"><input type="hidden" name="backup_id" value="<?=(int)$record['id']?>"><button name="action" value="verify_backup" type="submit">Verify</button><button name="action" value="mark_failed" type="submit" class="secondary">Failed</button></form><?php endif; ?>
</td></tr>
<?php endforeach; ?>
<?php if(!$records): ?><tr><td colspan="6">এখনো কোনো backup record নেই।</td></tr><?php endif; ?>
</tbody></table></div></section>
<section class="backup-card"><h2>Restore test history</h2><div class="backup-table-wrap"><table><thead><tr><th>Backup</th><th>Tested at</th><th>Environment</th><th>Result</th><th>Summary</th></tr></thead><tbody>
<?php foreach($restoreTests as $test): ?><tr><td>#<?=(int)$test['backup_id']?> · <?=backup_ops_e($test['backup_type'])?></td><td><?=backup_ops_e($test['tested_at'])?></td><td><?=backup_ops_e($test['environment_type'])?></td><td><?=backup_ops_e($test['result'])?></td><td><?=backup_ops_e($test['test_summary'])?></td></tr><?php endforeach; ?>
<?php if(!$restoreTests): ?><tr><td colspan="5">এখনো কোনো restore rehearsal record নেই।</td></tr><?php endif; ?>
</tbody></table></div></section>
</main></body></html>
