<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$user = admin_require_login();
admin_require_permission($user, 'system.health.view');

header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$checks = [];
$addCheck = static function (string $label, bool $ok, string $detail) use (&$checks) {
    $checks[] = ['label' => $label, 'ok' => $ok, 'detail' => $detail];
};

$addCheck('PHP runtime', PHP_VERSION_ID >= 70000, PHP_VERSION);
$addCheck('PDO extension', extension_loaded('PDO'), extension_loaded('PDO') ? 'সক্রিয়' : 'অনুপস্থিত');
$addCheck('MySQL PDO driver', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'সক্রিয়' : 'অনুপস্থিত');
$addCheck('Fileinfo extension', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'সক্রিয়' : 'অনুপস্থিত');
$addCheck('PHP error logging', (string) ini_get('log_errors') === '1', (string) ini_get('log_errors') === '1' ? 'সক্রিয়' : 'বন্ধ');
$displayErrors = strtolower((string) ini_get('display_errors'));
$addCheck('Error display protection', $displayErrors === '' || $displayErrors === '0' || $displayErrors === 'off', 'display_errors=' . ($displayErrors === '' ? 'default' : $displayErrors));

$dbOk = false;
try {
    $pdo = admin_pdo();
    $dbOk = (int) $pdo->query('SELECT 1')->fetchColumn() === 1;
    $addCheck('MySQL connection', $dbOk, $dbOk ? 'সংযোগ ও SELECT 1 সফল' : 'Database health query returned an unexpected result');

    $requiredTables = [
        'admin_users', 'audit_logs', 'site_settings', 'media_gallery',
        'homepage_revisions', 'homepage_publication', 'homepage_publication_history',
        'media_gallery_usage', 'media_gallery_trash', 'backup_operations', 'backup_restore_tests', 'backup_operations', 'backup_restore_tests',
    ];
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = :table_name'
    );
    $present = [];
    foreach ($requiredTables as $tableName) {
        $stmt->execute(['table_name' => $tableName]);
        if ((int) $stmt->fetchColumn() > 0) $present[] = $tableName;
    }
    $missing = array_values(array_diff($requiredTables, $present));
    $addCheck('Core schema readiness', count($missing) === 0,
        count($present) . '/' . count($requiredTables) . ' টেবিল পাওয়া গেছে'
        . ($missing ? '; অনুপস্থিত: ' . implode(', ', $missing) : ''));
} catch (Throwable $error) {
    error_log('Admin system health database check failed: ' . get_class($error) . ' ' . $error->getMessage());
    $addCheck('MySQL connection / schema', false, 'ডেটাবেজ পরীক্ষা ব্যর্থ; বিস্তারিত সার্ভার লগে সংরক্ষিত');
}

$galleryPath = dirname(__DIR__) . '/uploads/gallery';
$galleryExists = is_dir($galleryPath);
$galleryWritable = $galleryExists && is_writable($galleryPath);
$addCheck('Gallery storage directory', $galleryExists, $galleryExists ? 'ডিরেক্টরি বিদ্যমান' : 'ডিরেক্টরি তৈরি হয়নি');
$addCheck('Gallery storage writable', $galleryWritable, $galleryWritable ? 'ওয়েব সার্ভার লিখতে পারে' : 'লেখার অনুমতি নেই বা ডিরেক্টরি অনুপস্থিত');

$freeBytes = @disk_free_space(dirname(__DIR__));
$diskKnown = $freeBytes !== false;
$addCheck('Server disk availability', $diskKnown && $freeBytes > 104857600,
    $diskKnown ? number_format($freeBytes / 1073741824, 2) . ' GB free' : 'তথ্য পাওয়া যায়নি');

$failedCount = 0;
foreach ($checks as $check) {
    if (!$check['ok']) $failedCount++;
}
$overallOk = $failedCount === 0;

function system_health_e(string $value): string
{
    return admin_escape($value);
}
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>সিস্টেম স্বাস্থ্য | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<style>
.system-health-wrap{width:min(1040px,calc(100% - 28px));margin:26px auto 42px}
.system-health-panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:clamp(16px,3vw,26px);box-shadow:0 8px 28px rgba(25,58,48,.05)}
.system-health-title{margin:0 0 8px;font-size:clamp(21px,3vw,28px);color:#193a30}
.system-health-muted{color:#68796f;line-height:1.7;margin:0 0 18px}
.system-health-summary{padding:13px 16px;border-radius:10px;margin:18px 0;font-weight:700}
.system-health-summary.ok{background:#e8f5ec;color:#17643a}
.system-health-summary.warn{background:#fff6df;color:#76520a}
.system-health-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.system-health-item{border:1px solid #e5ece4;border-radius:10px;padding:13px;min-width:0}
.system-health-item strong{display:block;color:#193a30;margin-bottom:5px}
.system-health-item p{margin:0;color:#68796f;overflow-wrap:anywhere;font-size:14px}
.system-health-state{font-size:12px;font-weight:700;display:inline-block;margin-bottom:6px}
.system-health-state.ok{color:#17643a}.system-health-state.bad{color:#9c3024}
.system-health-note{font-size:13px;color:#68796f;line-height:1.7;margin:18px 0 0}
@media(max-width:640px){.system-health-list{grid-template-columns:1fr}.system-health-wrap{margin-top:16px}}
</style>
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'সিস্টেম স্বাস্থ্য', 'system-health'); ?>
<main class="system-health-wrap">
<section class="system-health-panel">
<h1 class="system-health-title">সিস্টেম স্বাস্থ্য ও প্রস্তুতি</h1>
<p class="system-health-muted">এটি একটি read-only operational check। কোনো সেটিংস, রেকর্ড, ফাইল বা ডেটাবেজ পরিবর্তন করা হয় না।</p>
<div class="system-health-summary <?= $overallOk ? 'ok' : 'warn' ?>">
<?= $overallOk ? 'সব পরীক্ষিত অবস্থা স্বাভাবিক।' : number_format($failedCount) . 'টি পরীক্ষায় সতর্কতা পাওয়া গেছে।' ?>
</div>
<div class="system-health-list">
<?php foreach ($checks as $check): ?>
<article class="system-health-item">
<span class="system-health-state <?= $check['ok'] ? 'ok' : 'bad' ?>"><?= $check['ok'] ? 'SUCCESS' : 'WARNING' ?></span>
<strong><?= system_health_e($check['label']) ?></strong>
<p><?= system_health_e($check['detail']) ?></p>
</article>
<?php endforeach; ?>
</div>
<p class="system-health-note">সতর্কতা: এই প্যানেল সীমিত runtime signal দেখায়; এটি HostNin control panel, full PHP error log, backup restore rehearsal বা authenticated end-to-end application QA-এর বিকল্প নয়। কোনো সংবেদনশীল কনফিগারেশন তথ্য বা absolute server path এখানে প্রকাশ করা হয় না।</p>
</section>
</main>
</body>
</html>
