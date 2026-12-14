<?php
declare(strict_types=1);

$host = getenv('HOMEPAGE_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('HOMEPAGE_TEST_DB_PORT') ?: '3306';
$name = getenv('HOMEPAGE_TEST_DB_NAME') ?: 'homepage_builder_test';
$user = getenv('HOMEPAGE_TEST_DB_USER') ?: 'root';
$password = getenv('HOMEPAGE_TEST_DB_PASSWORD') ?: '';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$pdo->exec("CREATE TABLE admin_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(32) NOT NULL DEFAULT 'reviewer',
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$migration = file_get_contents(__DIR__ . '/../database/migrations/026_homepage_builder.sql');
if (!is_string($migration) || trim($migration) === '') {
    throw new RuntimeException('Migration 026 is empty or unreadable.');
}
$statements = array_filter(array_map('trim', explode(';', $migration)));
foreach ($statements as $statement) {
    if ($statement !== '') $pdo->exec($statement);
}
// Replaying the exact migration must remain safe and must not duplicate singleton seed data.
foreach ($statements as $statement) {
    if ($statement !== '') $pdo->exec($statement);
}

$expectedTables = ['homepage_revisions', 'homepage_publication', 'homepage_publication_history'];
$check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
foreach ($expectedTables as $table) {
    $check->execute([$table]);
    if ((int) $check->fetchColumn() !== 1) throw new RuntimeException('Missing migration table: ' . $table);
}

$publicationRows = (int) $pdo->query('SELECT COUNT(*) FROM homepage_publication')->fetchColumn();
if ($publicationRows !== 1) throw new RuntimeException('Migration replay duplicated or omitted the singleton publication row.');

$admin = $pdo->prepare('INSERT INTO admin_users (name,email,password_hash,role) VALUES (?,?,?,?)');
$admin->execute(['CI Admin One', 'homepage-one@example.invalid', 'not-a-login-hash', 'admin']);
$creator = (int) $pdo->lastInsertId();
$admin->execute(['CI Admin Two', 'homepage-two@example.invalid', 'not-a-login-hash', 'reviewer']);
$approver = (int) $pdo->lastInsertId();
$admin->execute(['CI Admin Three', 'homepage-three@example.invalid', 'not-a-login-hash', 'admin']);
$publisher = (int) $pdo->lastInsertId();

$payload = json_encode([
    'schema_version' => 1,
    'sections' => ['hero' => ['visible' => true]],
    'copy' => ['hero_text' => ['bn' => 'সচেতন সমাজ গড়ি', 'en' => 'Build an aware community']],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$insertRevision = $pdo->prepare("INSERT INTO homepage_revisions (revision_no,payload_json,status,created_by) VALUES (?,?, 'draft', ?)");
$insertRevision->execute([1, $payload, $creator]);
$revision = (int) $pdo->lastInsertId();

$approve = $pdo->prepare("UPDATE homepage_revisions SET status='approved', approved_by=?, approved_at=NOW() WHERE id=? AND status='draft'");
$approve->execute([$approver, $revision]);
if ($approve->rowCount() !== 1) throw new RuntimeException('Draft-to-approved persistence failed.');

$pdo->beginTransaction();
$pdo->prepare('UPDATE homepage_publication SET revision_id=?, updated_by=? WHERE id=1')->execute([$revision, $publisher]);
$pdo->prepare("UPDATE homepage_revisions SET status='published', published_at=NOW() WHERE id=? AND status='approved'")->execute([$revision]);
$pdo->prepare("INSERT INTO homepage_publication_history (revision_id,previous_revision_id,action,actor_admin_id) VALUES (?,NULL,'publish',?)")->execute([$revision, $publisher]);
$pdo->commit();

$published = (int) $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1')->fetchColumn();
if ($published !== $revision) throw new RuntimeException('Publication pointer did not persist.');
$historyCount = (int) $pdo->query('SELECT COUNT(*) FROM homepage_publication_history')->fetchColumn();
if ($historyCount !== 1) throw new RuntimeException('Publication history did not persist exactly once.');

// Recreate a rollback draft from the published revision; do not mutate its history.
$source = $pdo->prepare("SELECT payload_json, status FROM homepage_revisions WHERE id=?");
$source->execute([$revision]);
$sourceRow = $source->fetch();
if (!$sourceRow || $sourceRow['status'] !== 'published') throw new RuntimeException('Rollback source must be a published revision.');
$rollbackPayload = $sourceRow['payload_json'];
$pdo->prepare("INSERT INTO homepage_revisions (revision_no,payload_json,status,created_by,source_revision_id) VALUES (2,?,'draft',?,?)")
    ->execute([$rollbackPayload, $publisher, $revision]);
$rollbackRevision = (int) $pdo->lastInsertId();

$pdo->prepare("UPDATE homepage_revisions SET status='approved',approved_by=?,approved_at=NOW() WHERE id=? AND status='draft'")
    ->execute([$creator, $rollbackRevision]);
$rollbackCheck = $pdo->prepare('SELECT status, created_by, approved_by, source_revision_id, payload_json FROM homepage_revisions WHERE id=?');
$rollbackCheck->execute([$rollbackRevision]);
$rollbackRow = $rollbackCheck->fetch();
if (!$rollbackRow || $rollbackRow['status'] !== 'approved'
    || (int) $rollbackRow['created_by'] !== $publisher
    || (int) $rollbackRow['approved_by'] !== $creator
    || (int) $rollbackRow['source_revision_id'] !== $revision
    || $rollbackRow['payload_json'] !== $rollbackPayload) {
    throw new RuntimeException('Rollback draft provenance, maker-checker actors or payload did not persist.');
}

// A different Admin publishes the rollback draft and the publication history records the prior pointer.
$pdo->beginTransaction();
$pdo->prepare('UPDATE homepage_publication SET revision_id=?, updated_by=? WHERE id=1')
    ->execute([$rollbackRevision, $approver]);
$pdo->prepare("UPDATE homepage_revisions SET status='published',published_at=NOW() WHERE id=? AND status='approved'")
    ->execute([$rollbackRevision]);
$pdo->prepare("INSERT INTO homepage_publication_history (revision_id,previous_revision_id,action,actor_admin_id) VALUES (?,?,'rollback_publish',?)")
    ->execute([$rollbackRevision, $revision, $approver]);
$pdo->commit();

$finalPointer = (int) $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1')->fetchColumn();
if ($finalPointer !== $rollbackRevision) throw new RuntimeException('Rollback publication pointer did not persist.');
$rollbackHistory = $pdo->query("SELECT COUNT(*) FROM homepage_publication_history WHERE action='rollback_publish' AND revision_id=" . $rollbackRevision)->fetchColumn();
if ((int) $rollbackHistory !== 1) throw new RuntimeException('Rollback publication history was not recorded exactly once.');

$pdo->beginTransaction();
$pdo->prepare('INSERT INTO homepage_revisions (revision_no,payload_json,status,created_by) VALUES (?,?,\'draft\',?)')->execute([2, $payload, $creator]);
$pdo->rollBack();
$revisionCount = (int) $pdo->query('SELECT COUNT(*) FROM homepage_revisions')->fetchColumn();
if ($revisionCount !== 2) throw new RuntimeException('Transaction rollback did not remove the uncommitted draft.');

echo "PASS: Migration 026 replay, bilingual JSON, distinct creator/approver/publisher actors, publication history, rollback draft provenance, rollback publish and transaction rollback verified.\\n";
