<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$read = function (string $path) use ($root): string {
    $value = file_get_contents($root . '/' . $path);
    if (!is_string($value)) { fwrite(STDERR, "FAIL: missing source {$path}\n"); exit(1); }
    return $value;
};
$script = $read('scripts/locality-import-preview.php');
$page = $read('admin/locality-import.php');
$migration = $read('database/migrations/030_locality_import_preview.sql');
$databaseUpdate = $read('admin/database-update.php');
$navigation = $read('includes/admin_layout.php');
$checks = [
    [$script, "if (PHP_SAPI !== 'cli')", 'CLI-only import runner'],
    [$script, "hash_file('sha256', $file)", 'input checksum'],
    [$script, 'is_link(', 'reject symlink input'],
    [$script, "validation_status='duplicate_batch'", 'same-batch duplicate detection'],
    [$script, 'duplicate_existing', 'existing source-key duplicate detection'],
    [$script, 'Parent record batch-এ নেই', 'parent hierarchy validation'],
    [$script, 'sourceRefs', 'source evidence inspection'],
    [$script, 'Canonical locality table was not changed.', 'preview does not write canonical localities'],
    [$page, "admin_require_permission(\$user, 'community.import')", 'permission-protected preview dashboard'],
    [$page, 'LIMIT 50 OFFSET', 'candidate pagination'],
    [$page, 'admin_escape', 'escaped output'],
    [$migration, 'locality_import_batches', 'batch staging table'],
    [$migration, 'locality_import_candidates', 'candidate staging table'],
    [$migration, 'ON DELETE CASCADE', 'batch candidate lifecycle'],
    [$databaseUpdate, "'030' => '030_locality_import_preview.sql'", 'migration allowlist'],
    [$navigation, "'locality-import.php', 'community.import'", 'Admin navigation'],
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
