<?php
declare(strict_types=1);

// CLI-only, read-only preview. This script never executes migration SQL.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

try {
    /** @var PDO $pdo */
    $pdo = require dirname(__DIR__) . '/includes/db.php';

    $expectedTables = array(
        'websites',
        'website_domains',
        'website_admin_access',
        'website_database_profiles',
        'website_deployments'
    );

    $tableStmt = $pdo->prepare(
        'SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
    );
    $existing = array();
    foreach ($expectedTables as $tableName) {
        $tableStmt->execute(array('table_name' => $tableName));
        if ($tableStmt->fetchColumn()) {
            $existing[] = $tableName;
        }
    }

    $fkStmt = $pdo->query(
        "SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME,
                REFERENCED_COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND REFERENCED_TABLE_NAME = 'admin_users'
         ORDER BY TABLE_NAME, CONSTRAINT_NAME"
    );
    $actorForeignKeys = $fkStmt->fetchAll(PDO::FETCH_ASSOC);

    $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
    $missing = array_values(array_diff($expectedTables, $existing));

    $report = array(
        'mode' => 'read_only_preview',
        'mysql_version' => $version,
        'registry_tables_expected' => $expectedTables,
        'registry_tables_already_present' => $existing,
        'registry_tables_missing' => $missing,
        'registry_migration_applied' => count($missing) === 0,
        'admin_users_foreign_key_count' => count($actorForeignKeys),
        'admin_users_foreign_keys' => $actorForeignKeys,
        'planned_change' => 'Create five additive central Website Registry tables only.',
        'production_write_performed' => false,
        'migration_executed' => false,
        'next_gate' => 'Review this output and test migration 034 on a disposable database before requesting any Production approval.'
    );

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Read-only registry preview failed: ' . get_class($error) . PHP_EOL);
    exit(2);
}
