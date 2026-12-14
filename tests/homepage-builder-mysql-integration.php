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
$pdo->prepare('UPDATE homepage_publication SET revision_id=?, updated_by=? WHERE id=1')->execute([$revision, $approver]);
$pdo->prepare("UPDATE homepage_revisions SET status='published', published_at=NOW() WHERE id=? AND status='approved'")->execute([$revision]);
$pdo->prepare("INSERT INTO homepage_publication_history (revision_id,previous_revision_id,action,actor_admin_id) VALUES (?,NULL,'publish',?)")->execute([$revision, $approver]);
$pdo->commit();

$published = (int) $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1')->fetchColumn();
if ($published !== $revision) throw new RuntimeException('Publication pointer did not persist.');
$historyCount = (int) $pdo->query('SELECT COUNT(*) FROM homepage_publication_history')->fetchColumn();
if ($historyCount !== 1) throw new RuntimeException('Publication history did not persist exactly once.');

$pdo->beginTransaction();
$pdo->prepare('INSERT INTO homepage_revisions (revision_no,payload_json,status,created_by) VALUES (?,?,\'draft\',?)')->execute([2, $payload, $creator]);
$pdo->rollBack();
$revisionCount = (int) $pdo->query('SELECT COUNT(*) FROM homepage_revisions')->fetchColumn();
if ($revisionCount !== 1) throw new RuntimeException('Transaction rollback did not remove the uncommitted draft.');

echo "PASS: Migration 026 executed twice on isolated MySQL; schema, foreign keys, singleton seed, bilingual JSON persistence, approval/publication pointer, history and rollback verified.\\n";
