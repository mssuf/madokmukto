<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$read = function (string $path) use ($root): string {
    $value = file_get_contents($root . '/' . $path);
    if (!is_string($value)) {
        fwrite(STDERR, "FAIL: missing locality import source: {$path}\n");
        exit(1);
    }
    return $value;
};
$script = $read('scripts/locality-import-preview.php');
$page = $read('admin/locality-import.php');
$migration = $read('database/migrations/030_locality_import_preview.sql');
$databaseUpdate = $read('admin/database-update.php');
$navigation = $read('includes/admin_layout.php');
$checks = [
    [$script, "if (PHP_SAPI !== 'cli')", 'import preview runner is CLI-only'],
    [$script, "hash_file('sha256', $file)", 'input file checksum is recorded'],
    [$script, "is_link($file)", 'symlink inputs are rejected'],
    [$script, "validation_status='duplicate_batch'", 'same-batch duplicate detection is present'],
    [$script, "duplicate_existing", 'existing source-key duplicate detection is present'],
    [$script, "Parent record batch-এ নেই", 'unresolved or mismatched parent records are rejected'],
    [$script, "sourceRefs", 'source provenance references are inspected'],
    [$script, "Canonical locality table was not changed.", 'preview explicitly avoids canonical locality writes'],
    [$page, "admin_require_permission($user, 'community.import')", 'preview dashboard enforces import permission'],
    [$page, "LIMIT 50 OFFSET", 'candidate rows are paginated'],
    [$page, "htmlspecialchars", 'output uses escaped content via shared helper'],
    [$migration, 'locality_import_batches', 'migration creates isolated batch table'],
    [$migration, 'locality_import_candidates', 'migration creates isolated candidate table'],
    [$migration, 'ON DELETE CASCADE', 'candidate cleanup follows batch lifecycle'],
    [$databaseUpdate, "'030' => '030_locality_import_preview.sql'", 'migration 030 is allowlisted'],
    [$navigation, "'locality-import.php', 'community.import'", 'preview route is discoverable in Admin navigation'],
];
foreach ($checks as $check) {
    if (strpos($check[0], $check[1]) === false) {
        fwrite(STDERR, "FAIL: {$check[2]}\n");
        exit(1);
    }
}
if (strpos($script, 'INSERT INTO community_localities') !== false
    || strpos($script, 'UPDATE community_localities') !== false
    || strpos($script, 'DELETE FROM community_localities') !== false) {
    fwrite(STDERR, "FAIL: preview runner must not mutate canonical locality rows\n");
    exit(1);
}
echo "PASS: " . count($checks) . " locality import preview contracts\n";
