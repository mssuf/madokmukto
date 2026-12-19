<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/locality-source-url.php';
$user = admin_require_login();
admin_require_permission($user, 'community.import');
$pdo = admin_pdo();
$candidateColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='locality_import_candidates'")->fetchAll(PDO::FETCH_COLUMN);
$codeSystemSelect = in_array('source_code_system', $candidateColumns, true) ? 'source_code_system' : 'NULL AS source_code_system';

function li_e($value): string { return admin_escape((string) ($value ?? '')); }
$batchId = max(0, (int) ($_GET['batch'] ?? 0));
$pageNumber = max(1, (int) ($_GET['page'] ?? 1));
$filter = (string) ($_GET['status'] ?? 'all');
$allowedFilters = ['all','valid','warning','invalid','duplicate_batch','duplicate_existing'];
if (!in_array($filter, $allowedFilters, true)) $filter = 'all';
$batchRows = $pdo->query("SELECT id,source_publisher,source_dataset,dataset_version,license_status,file_sha256,total_records,valid_records,warning_records,duplicate_records,invalid_records,status,created_at FROM locality_import_batches ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
$selectedBatch = null;
$candidates = [];
$totalCandidates = 0;
$totalPages = 0;
if ($batchId > 0) {
    $batchQuery = $pdo->prepare("SELECT * FROM locality_import_batches WHERE id=? LIMIT 1");
    $batchQuery->execute([$batchId]);
    $selectedBatch = $batchQuery->fetch(PDO::FETCH_ASSOC);
    if ($selectedBatch) {
        $where = 'batch_id=?';
        $params = [$batchId];
        if ($filter !== 'all') {
            $where .= ' AND validation_status=?';
            $params[] = $filter;
        }
        $countQuery = $pdo->prepare("SELECT COUNT(*) FROM locality_import_candidates WHERE {$where}");
        $countQuery->execute($params);
        $totalCandidates = (int) $countQuery->fetchColumn();
        $totalPages = max(1, (int) ceil($totalCandidates / 50));
        if ($pageNumber > $totalPages) $pageNumber = $totalPages;
        $offset = ($pageNumber - 1) * 50;
        $candidateQuery = $pdo->prepare("SELECT id,source_record_key,locality_type,name_bn,name_en,source_code,{$codeSystemSelect},parent_source_key,validation_status,validation_message,matched_locality_id FROM locality_import_candidates WHERE {$where} ORDER BY id ASC LIMIT 50 OFFSET {$offset}");
        $candidateQuery->execute($params);
        $candidates = $candidateQuery->fetchAll(PDO::FETCH_ASSOC);
    }
}
$baseUrl = 'locality-import.php?batch=' . $batchId;
$selectedSourceUrl = $selectedBatch ? locality_import_safe_source_url((string) ($selectedBatch['source_url'] ?? '')) : null;
?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>জাতীয় এলাকার ডেটা আমদানি যাচাই</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1180px,calc(100% - 28px));margin:auto}main{padding:24px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:18px;margin:16px 0}.muted{color:#68776e}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:780px}td,th{text-align:left;padding:9px;border-bottom:1px solid #edf1ec;font-size:13px;vertical-align:top}.pill{display:inline-block;padding:3px 8px;border-radius:20px;background:#eef3ef;font-size:12px}.warning{background:#fff3d9}.invalid{background:#ffe9e5}.good{background:#e6f5e9}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.metric{background:#f5f8f4;border-radius:10px;padding:12px}.metric strong{display:block;font-size:20px}.btn{display:inline-block;padding:7px 10px;border-radius:8px;background:#176344;color:#fff;text-decoration:none}.filter{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.filter select{padding:8px;border:1px solid #d4dfd4;border-radius:8px}@media(max-width:700px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.panel{padding:13px}}
</style></head><body class="admin-module-page"><?php admin_render_header($user, 'জাতীয় এলাকার ডেটা আমদানি যাচাই', 'locality-import'); ?><main class="wrap" id="admin-main-content">
<h1>জাতীয় এলাকার ডেটা আমদানি যাচাই</h1>
<p class="muted">এটি কেবল CLI-তে তৈরি করা Import Preview দেখায়। এই পৃষ্ঠা canonical community_localities টেবিলে কোনো তথ্য যোগ বা পরিবর্তন করে না। উৎসের লাইসেন্স ও প্রশাসনিক সম্পর্ক যাচাই না হওয়া পর্যন্ত কোনো রেকর্ড প্রকাশিত হবে না।</p>
<section class="panel">
<h2>সরকারি Geocode উৎস ও প্রশাসনিক কাঠামো</h2>
<p class="muted">BGISP-এর সরকারি পোর্টালে Division থেকে Village পর্যন্ত hierarchical geocode নির্বাচন, map filtering এবং Excel download সুবিধা বর্ণিত আছে। প্রকৃত Export ফাইল সংগ্রহ না করে কোনো API বা ডেটা-স্কিমা অনুমান করা হবে না।</p>
<div class="grid">
<div class="metric"><strong>BGISP</strong><small><a href="https://gis.gov.bd/" target="_blank" rel="noopener noreferrer">সরকারি GIS Platform ↗</a></small></div>
<div class="metric"><strong>BBS</strong><small><a href="https://bbs.gov.bd/pages/static-pages/6922dce2933eb65569e128ee" target="_blank" rel="noopener noreferrer">Geocode / Code Classification ↗</a></small></div>
<div class="metric"><strong>BBS Guide</strong><small><a href="https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-bbs/2026/4/ffc348ca-0f64-4883-a727-c8a739fe1842.pdf" target="_blank" rel="noopener noreferrer">২০২৬ Geocode নির্দেশিকা ↗</a></small></div>
<div class="metric"><strong>সতর্কতা</strong><small>BGISP Export এখনো এই সিস্টেমে সংযুক্ত/যাচাইকৃত নয়</small></div>
</div>
<h3>BBS Geocode স্তর</h3>
<div class="table-wrap"><table><thead><tr><th>স্তর</th><th>কোডের অংশ</th><th>মোট দৈর্ঘ্য</th></tr></thead><tbody>
<tr><td>বিভাগ</td><td>২ digit</td><td>২</td></tr><tr><td>জেলা (Zila)</td><td>২ digit</td><td>৪</td></tr>
<tr><td>উপজেলা / থানা / পৌরসভা / সিটি কর্পোরেশন</td><td>২ digit</td><td>৬</td></tr>
<tr><td>ইউনিয়ন / ওয়ার্ড</td><td>২ digit</td><td>৮</td></tr><tr><td>মৌজা / মহল্লা</td><td>৩ digit</td><td>১১</td></tr>
</tbody></table></div>
<p class="muted">কোড string হিসেবে সংরক্ষিত হবে, যাতে শুরুতে থাকা শূন্য বাদ না যায়। BBS ২০২৬ নির্দেশিকার প্রদর্শিত ১১ digit কাঠামো মৌজা/মহল্লা পর্যন্ত; আলাদা Village code segment এই নির্দেশিকায় নির্দিষ্ট নেই। তাই Village identifier BGISP বা অন্য যাচাইকৃত উৎস থেকে আলাদাভাবে নিতে হবে। BBS, BGISP, National Portal ও source-native code কখনো একত্র বা পরস্পরের বিকল্প করা হবে না।</p>
</section>
<section class="panel"><h2>সাম্প্রতিক Preview Batch</h2><div class="table-wrap"><table><thead><tr><th>Batch</th><th>উৎস</th><th>Version</th><th>রেকর্ড</th><th>Valid / Warning</th><th>Duplicate / Invalid</th><th>License</th><th>অবস্থা</th><th></th></tr></thead><tbody>
<?php foreach ($batchRows as $batch): ?><tr>
<td>#<?= (int) $batch['id'] ?><br><small><?= li_e($batch['created_at']) ?></small></td>
<td><?= li_e($batch['source_publisher']) ?><br><small><?= li_e($batch['source_dataset']) ?></small></td>
<td><?= li_e($batch['dataset_version']) ?></td>
<td><?= number_format((int) $batch['total_records']) ?></td>
<td><?= number_format((int) $batch['valid_records']) ?> / <?= number_format((int) $batch['warning_records']) ?></td>
<td><?= number_format((int) $batch['duplicate_records']) ?> / <?= number_format((int) $batch['invalid_records']) ?></td>
<td><span class="pill warning"><?= li_e($batch['license_status']) ?></span></td>
<td><span class="pill"><?= li_e($batch['status']) ?></span></td>
<td><a class="btn" href="locality-import.php?batch=<?= (int) $batch['id'] ?>">Preview</a></td>
</tr><?php endforeach; ?>
<?php if (!$batchRows): ?><tr><td colspan="9">এখনো কোনো Import Preview তৈরি হয়নি। CLI preview script ব্যবহার করে batch তৈরি করতে হবে।</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php if ($selectedBatch): ?>
<section class="panel"><h2>Batch #<?= (int) $selectedBatch['id'] ?> · <?= li_e($selectedBatch['source_dataset']) ?></h2>
<p class="muted"><?= li_e($selectedBatch['source_publisher']) ?> · Version <?= li_e($selectedBatch['dataset_version']) ?> · <?php if ($selectedSourceUrl !== null): ?><a href="<?= li_e($selectedSourceUrl) ?>" rel="noopener noreferrer" target="_blank">উৎস দেখুন</a><?php else: ?><span>উৎস URL নিরাপত্তার কারণে লিংক হিসেবে দেখানো হচ্ছে না</span><?php endif; ?></p>
<p><small>SHA-256: <?= li_e($selectedBatch['file_sha256']) ?></small></p>
<div class="grid">
<div class="metric"><strong><?= number_format((int) $selectedBatch['total_records']) ?></strong><small>মোট রেকর্ড</small></div>
<div class="metric"><strong><?= number_format((int) $selectedBatch['valid_records']) ?></strong><small>Valid</small></div>
<div class="metric"><strong><?= number_format((int) $selectedBatch['warning_records']) ?></strong><small>Warning</small></div>
<div class="metric"><strong><?= number_format((int) $selectedBatch['duplicate_records']) ?></strong><small>Duplicate</small></div>
</div>
<p class="muted">License status: <?= li_e($selectedBatch['license_status']) ?> · Batch status: <?= li_e($selectedBatch['status']) ?> · Invalid: <?= number_format((int) $selectedBatch['invalid_records']) ?></p>
<form class="filter" method="get"><input type="hidden" name="batch" value="<?= (int) $batchId ?>"><label for="status">Validation filter</label><select id="status" name="status">
<?php foreach ($allowedFilters as $option): ?><option value="<?= li_e($option) ?>"<?= $filter === $option ? ' selected' : '' ?>><?= li_e($option) ?></option><?php endforeach; ?>
</select><button class="btn" type="submit">ফিল্টার</button></form>
<div class="table-wrap"><table><thead><tr><th>Source key</th><th>ধরন</th><th>বাংলা / English নাম</th><th>Code system / Code</th><th>Parent source key</th><th>Validation</th></tr></thead><tbody>
<?php foreach ($candidates as $candidate): ?><tr>
<td><?= li_e($candidate['source_record_key']) ?></td><td><?= li_e($candidate['locality_type']) ?></td>
<td><?= li_e($candidate['name_bn']) ?><br><small><?= li_e($candidate['name_en']) ?></small></td>
<td><?= li_e($candidate['source_code_system']) ?><br><small><?= li_e($candidate['source_code']) ?></small></td><td><?= li_e($candidate['parent_source_key']) ?></td>
<td><span class="pill <?= in_array($candidate['validation_status'], ['invalid','duplicate_batch','duplicate_existing'], true) ? 'invalid' : ($candidate['validation_status'] === 'valid' ? 'good' : 'warning') ?>"><?= li_e($candidate['validation_status']) ?></span><br><small><?= li_e($candidate['validation_message']) ?></small></td>
</tr><?php endforeach; ?>
<?php if (!$candidates): ?><tr><td colspan="6">এই ফিল্টারে কোনো রেকর্ড পাওয়া যায়নি।</td></tr><?php endif; ?>
</tbody></table></div>
<p class="muted">দেখানো হচ্ছে <?= $totalCandidates ? ($offset + 1) : 0 ?>–<?= min($offset + 50, $totalCandidates) ?> / <?= number_format($totalCandidates) ?> রেকর্ড।</p>
<div class="filter">
<?php if ($pageNumber > 1): ?><a class="btn" href="<?= li_e($baseUrl . '&status=' . rawurlencode($filter) . '&page=' . ($pageNumber - 1)) ?>">আগের পৃষ্ঠা</a><?php endif; ?>
<?php if ($pageNumber < $totalPages): ?><a class="btn" href="<?= li_e($baseUrl . '&status=' . rawurlencode($filter) . '&page=' . ($pageNumber + 1)) ?>">পরের পৃষ্ঠা</a><?php endif; ?>
</div>
</section>
<?php elseif ($batchId > 0): ?><section class="panel"><p>নির্বাচিত Batch পাওয়া যায়নি।</p></section><?php endif; ?>
</main></body></html>
