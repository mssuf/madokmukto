<?php
declare(strict_types=1);

/**
 * Check the minimum coverage required for the selected backup type.
 *
 * Full backups cover every recovery component; database-only backups require
 * the database; files-only backups require application files, uploads,
 * private evidence and server-only configuration.
 */
function backup_ops_has_required_coverage(array $backup): bool
{
    $requirements = [
        'full' => [
            'includes_database',
            'includes_application_files',
            'includes_uploads',
            'includes_private_evidence',
            'includes_server_config',
        ],
        'database' => ['includes_database'],
        'files' => [
            'includes_application_files',
            'includes_uploads',
            'includes_private_evidence',
            'includes_server_config',
        ],
    ];

    $type = isset($backup['backup_type']) ? (string) $backup['backup_type'] : '';
    if (!isset($requirements[$type])) {
        return false;
    }

    foreach ($requirements[$type] as $field) {
        if (!isset($backup[$field]) || (int) $backup[$field] !== 1) {
            return false;
        }
    }

    return true;
}

/**
 * Restore rehearsals are eligible only for a verified, complete full-account
 * recovery package. Partial inventory records are never recovery sets.
 */
function backup_ops_is_restore_eligible(array $backup): bool
{
    return isset($backup['status'], $backup['backup_type'])
        && (string) $backup['status'] === 'verified'
        && (string) $backup['backup_type'] === 'full'
        && backup_ops_has_required_coverage($backup);
}
