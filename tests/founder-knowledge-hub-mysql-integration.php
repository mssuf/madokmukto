<?php
declare(strict_types=1);

/**
 * Isolated MySQL integration test for Migration 034.
 * Requires a disposable database configured through MIGRATION_034_TEST_DB_*.
 * This test creates only its own test schema and must never point at Production.
 */
$host = getenv('MIGRATION_034_TEST_DB_HOST') ?: '';
$port = getenv('MIGRATION_034_TEST_DB_PORT') ?: '3306';
$name = getenv('MIGRATION_034_TEST_DB_NAME') ?: '';
$user = getenv('MIGRATION_034_TEST_DB_USER') ?: '';
$password = getenv('MIGRATION_034_TEST_DB_PASSWORD') ?: '';

if ($host === '' || $name === '' || $user === '') {
    fwrite(STDERR, "FAIL: isolated Migration 034 database environment is incomplete." . PHP_EOL);
    exit(1);
}

function migration_034_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

function migration_034_apply(PDO $pdo, $sql)
{
    $statements = preg_split('/;\\s*(?:\\r?\\n|$)/', trim($sql));
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

$dsn = 'mysql:host=' . $host . ';port=' . (int) $port . ';dbname=' . $name . ';charset=utf8mb4';
$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// Minimal parent table for the migration's foreign keys; all test data is disposable.
$pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("DELETE FROM admin_users");
$pdo->exec("DROP TABLE IF EXISTS founder_source_items");
$pdo->exec("DROP TABLE IF EXISTS founder_sources");

$migrationPath = dirname(__DIR__) . '/database/migrations/034_founder_knowledge_hub.sql';
$migrationSql = file_get_contents($migrationPath);
migration_034_assert($migrationSql !== false, 'Migration 034 file is readable');

migration_034_apply($pdo, $migrationSql);
migration_034_apply($pdo, $migrationSql);
migration_034_assert((int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('founder_sources','founder_source_items')")->fetchColumn() === 2, 'fresh apply and replay preserve both tables');

$pdo->exec("INSERT INTO admin_users () VALUES ()");
$adminId = (int) $pdo->lastInsertId();

$source = $pdo->prepare("INSERT INTO founder_sources (entity_scope,source_type,access_method,label,source_url,verification_status,status,authorization_note,created_by) VALUES ('foundation','official_website','manual','Test source','https://example.org/source','verified','active','CI-authorized test fixture',:admin)");
$source->execute(['admin' => $adminId]);
$sourceId = (int) $pdo->lastInsertId();

$duplicateSourceRejected = false;
try {
    $duplicate = $pdo->prepare("INSERT INTO founder_sources (entity_scope,source_type,label,source_url,created_by) VALUES ('foundation','official_website','Duplicate source','https://example.org/source',:admin)");
    $duplicate->execute(['admin' => $adminId]);
} catch (PDOException $exception) {
    $duplicateSourceRejected = (string) $exception->getCode() === '23000';
}
migration_034_assert($duplicateSourceRejected, 'duplicate source URL is rejected by unique index');

$item = $pdo->prepare("INSERT INTO founder_source_items (source_id,title,summary,canonical_url,normalized_hash,language_code,collected_at,review_status,created_by) VALUES (:source,'Test item','Test summary',:url,:hash,'en',NOW(),'pending',:admin)");
$item->execute(['source' => $sourceId, 'url' => 'https://example.org/item/one', 'hash' => str_repeat('a', 64), 'admin' => $adminId]);

$duplicateCanonicalRejected = false;
try {
    $item->execute(['source' => $sourceId, 'url' => 'https://example.org/item/one', 'hash' => str_repeat('b', 64), 'admin' => $adminId]);
} catch (PDOException $exception) {
    $duplicateCanonicalRejected = (string) $exception->getCode() === '23000';
}
migration_034_assert($duplicateCanonicalRejected, 'duplicate canonical URL is rejected');

$duplicateHashRejected = false;
try {
    $item->execute(['source' => $sourceId, 'url' => 'https://example.org/item/two', 'hash' => str_repeat('a', 64), 'admin' => $adminId]);
} catch (PDOException $exception) {
    $duplicateHashRejected = (string) $exception->getCode() === '23000';
}
migration_034_assert($duplicateHashRejected, 'duplicate normalized hash is rejected');

// Verify a disabled, still-verified source can be reactivated; removed sources stay removed.
$pdo->exec("UPDATE founder_sources SET status='disabled' WHERE id=" . $sourceId);
$pdo->exec("UPDATE founder_sources SET status='active' WHERE id=" . $sourceId . " AND status='disabled' AND verification_status='verified'");
migration_034_assert($pdo->query("SELECT status FROM founder_sources WHERE id=" . $sourceId)->fetchColumn() === 'active', 'verified disabled source can be reactivated');
$pdo->exec("UPDATE founder_sources SET status='removed' WHERE id=" . $sourceId);
$pdo->exec("UPDATE founder_sources SET status='active' WHERE id=" . $sourceId . " AND status='disabled' AND verification_status='verified'");
migration_034_assert($pdo->query("SELECT status FROM founder_sources WHERE id=" . $sourceId)->fetchColumn() === 'removed', 'soft-removed source is not reactivated through disabled-source path');

// A failed operation must leave no partial data after explicit rollback.
$pdo->beginTransaction();
$pdo->prepare("INSERT INTO founder_source_items (source_id,title,summary,canonical_url,normalized_hash,language_code,collected_at,review_status,created_by) VALUES (:source,'Rollback item','Rollback summary','https://example.org/item/rollback',:hash,'en',NOW(),'pending',:admin)")
    ->execute(['source' => $sourceId, 'hash' => str_repeat('c', 64), 'admin' => $adminId]);
$pdo->rollBack();
$rollbackCount = (int) $pdo->query("SELECT COUNT(*) FROM founder_source_items WHERE canonical_url='https://example.org/item/rollback'")->fetchColumn();
migration_034_assert($rollbackCount === 0, 'transaction rollback removes uncommitted review item');

echo "PASS: Migration 034 fresh apply/replay, URL/hash uniqueness, verified-source reactivation and transaction rollback." . PHP_EOL;
