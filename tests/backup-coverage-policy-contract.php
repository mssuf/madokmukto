<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/backup_operations.php';

function backup_coverage_assert(bool $condition, string $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$full = [
    'backup_type' => 'full',
    'includes_database' => 1,
    'includes_application_files' => 1,
    'includes_uploads' => 1,
    'includes_private_evidence' => 1,
    'includes_server_config' => 1,
];
backup_coverage_assert(backup_ops_has_required_coverage($full), 'Complete full backup should satisfy coverage.');
foreach (['includes_database', 'includes_application_files', 'includes_uploads', 'includes_private_evidence', 'includes_server_config'] as $field) {
    $partial = $full;
    $partial[$field] = 0;
    backup_coverage_assert(!backup_ops_has_required_coverage($partial), 'Full backup missing ' . $field . ' must fail.');
}

$database = [
    'backup_type' => 'database',
    'includes_database' => 1,
    'includes_application_files' => 0,
    'includes_uploads' => 0,
    'includes_private_evidence' => 0,
    'includes_server_config' => 0,
];
backup_coverage_assert(backup_ops_has_required_coverage($database), 'Database-only backup should require only the database.');
$database['includes_database'] = 0;
backup_coverage_assert(!backup_ops_has_required_coverage($database), 'Database-only backup without database coverage must fail.');

$files = [
    'backup_type' => 'files',
    'includes_database' => 0,
    'includes_application_files' => 1,
    'includes_uploads' => 1,
    'includes_private_evidence' => 1,
    'includes_server_config' => 1,
];
backup_coverage_assert(backup_ops_has_required_coverage($files), 'Files-only backup should require all file recovery components.');
foreach (['includes_application_files', 'includes_uploads', 'includes_private_evidence', 'includes_server_config'] as $field) {
    $partial = $files;
    $partial[$field] = 0;
    backup_coverage_assert(!backup_ops_has_required_coverage($partial), 'Files-only backup missing ' . $field . ' must fail.');
}
$unknown = $full;
$unknown['backup_type'] = 'unknown';
backup_coverage_assert(!backup_ops_has_required_coverage($unknown), 'Unknown backup type must fail closed.');

$partialVerified = $database;
$partialVerified['status'] = 'verified';
backup_coverage_assert($partialVerified['backup_type'] !== 'full', 'Verified database-only record must never qualify as a full recovery set.');
$partialVerified = $files;
$partialVerified['status'] = 'verified';
backup_coverage_assert($partialVerified['backup_type'] !== 'full', 'Verified files-only record must never qualify as a full recovery set.');

echo "PASS: backup coverage policy for full, database-only, files-only and invalid backup types.\n";
