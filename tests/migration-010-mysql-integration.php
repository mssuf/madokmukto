<?php
declare(strict_types=1);

$host = getenv('MIGRATION_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('MIGRATION_TEST_DB_PORT') ?: '3306';
$name = getenv('MIGRATION_TEST_DB_NAME') ?: 'migration_010_test';
$user = getenv('MIGRATION_TEST_DB_USER') ?: 'root';
$password = getenv('MIGRATION_TEST_DB_PASSWORD') ?: '';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$migration = file_get_contents(__DIR__ . '/../database/migrations/010_locality_provenance.sql');
if (!is_string($migration) || trim($migration) === '') {
    throw new RuntimeException('Migration 010 is empty or unreadable.');
}
// The migration is a standalone SQL file; strip its line comments before statement parsing.
$migration = preg_replace('/^\\s*--.*$/m', '', $migration) ?? $migration;
$splitSqlStatements = static function (string $sql): array {
    $statements = [];
    $buffer = '';
    $quote = null;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\\\' && $quote !== '`' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($char === $quote) {
                if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                    $buffer .= $sql[++$i];
                    continue;
                }
                $quote = null;
            }
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === ';') {
            if (trim($buffer) !== '') $statements[] = trim($buffer);
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }
    if (trim($buffer) !== '') $statements[] = trim($buffer);
    return $statements;
};
$statements = $splitSqlStatements($migration);
$runMigration = static function () use ($pdo, $statements): void {
    foreach ($statements as $statement) {
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
};
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

// Scenario A: fresh schema; exact migration can be applied twice.
$pdo->exec('DROP TABLE IF EXISTS community_localities');
$pdo->exec("CREATE TABLE community_localities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id BIGINT UNSIGNED NULL,
    locality_type VARCHAR(32) NOT NULL,
    code VARCHAR(64) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT INTO community_localities (id,parent_id,locality_type,code) VALUES
    (1,NULL,'union','GPR-01'),
    (2,1,'village','VIL-01')");
$runMigration();
$runMigration();

$columns = $pdo->query("SELECT column_name FROM information_schema.columns
    WHERE table_schema=DATABASE() AND table_name='community_localities'")->fetchAll(PDO::FETCH_COLUMN);
foreach (['source_title', 'source_url', 'relationship_status', 'source_checked_on'] as $column) {
    $assert(in_array($column, $columns, true), 'Missing migration 010 column: ' . $column);
}
$unionStatement = $pdo->query("SELECT relationship_status FROM community_localities WHERE id=1");
$union = $unionStatement->fetchColumn();
$unionStatement->closeCursor();
$villageStatement = $pdo->query("SELECT relationship_status FROM community_localities WHERE id=2");
$village = $villageStatement->fetchColumn();
$villageStatement->closeCursor();
$assert($union === 'not_applicable', 'Union relationship status should be not_applicable.');
$assert($village === 'unverified', 'Village-to-union relationship must remain unverified.');

// Curated values, a verified decision, and the review date must survive a full replay.
$pdo->exec("UPDATE community_localities SET
    source_title='Locally reviewed source',
    source_url='https://example.invalid/verified-source',
    relationship_status='verified',
    source_checked_on='2026-12-01'
    WHERE id=2");
$runMigration();
$curatedStatement = $pdo->query("SELECT source_title,source_url,relationship_status,source_checked_on
    FROM community_localities WHERE id=2");
$curated = $curatedStatement->fetch();
$curatedStatement->closeCursor();
$assert($curated['source_title'] === 'Locally reviewed source', 'Replay overwrote curated source_title.');
$assert($curated['source_url'] === 'https://example.invalid/verified-source', 'Replay overwrote curated source_url.');
$assert($curated['relationship_status'] === 'verified', 'Replay overwrote an approved verification decision.');
$assert($curated['source_checked_on'] === '2026-12-01', 'Replay changed source_checked_on.');

// Scenario B: partial prior application with one provenance column already present.
$pdo->exec('DROP TABLE community_localities');
$pdo->exec("CREATE TABLE community_localities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id BIGINT UNSIGNED NULL,
    locality_type VARCHAR(32) NOT NULL,
    code VARCHAR(64) NULL,
    source_title VARCHAR(255) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT INTO community_localities (id,parent_id,locality_type,code,source_title)
    VALUES (1,NULL,'union','GPR-02','Pre-existing curated source')");
$runMigration();
$partialStatement = $pdo->query("SELECT source_title,relationship_status FROM community_localities WHERE id=1");
$partial = $partialStatement->fetch();
$partialStatement->closeCursor();
$assert($partial['source_title'] === 'Pre-existing curated source', 'Partial rerun overwrote a pre-existing source_title.');
$assert($partial['relationship_status'] === 'not_applicable', 'Partial rerun did not backfill relationship status.');

echo "PASS: migration 010 fresh apply, exact replay, curated-value preservation, and partial-column recovery.\n";
