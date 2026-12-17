<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/multi_tenant/TenantActorMigrationPlanner.php';
require dirname(__DIR__) . '/includes/multi_tenant/TenantAdminActorSynchronizer.php';
require dirname(__DIR__) . '/includes/multi_tenant/TenantAuthenticationRetirementPlanner.php';

$dsn = getenv('TENANT_TEST_DSN');
$user = getenv('TENANT_TEST_USER');
$password = getenv('TENANT_TEST_PASSWORD');
$centralDsn = getenv('TENANT_CENTRAL_DSN');
if (!$dsn || !$centralDsn || $user === false || $password === false) {
    fwrite(STDERR, "Tenant MySQL integration environment is missing.\n");
    exit(2);
}
$centralPdo = new PDO($centralDsn, $user, $password, array(
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
));
$pdo = new PDO($dsn, $user, $password, array(
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
));

$centralPdo->exec('SET FOREIGN_KEY_CHECKS=0');
$centralPdo->exec('DROP TABLE IF EXISTS admin_users');
$centralPdo->exec('SET FOREIGN_KEY_CHECKS=1');
$centralPdo->exec("CREATE TABLE admin_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    status ENUM('active','disabled') NOT NULL DEFAULT 'active',
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$centralPdo->exec("INSERT INTO admin_users (id,name,status,password_hash)
                   VALUES (41,'Central Reviewer','active','central-secret'),
                          (42,'Central Disabled','disabled','central-secret')");

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (array('tenant_child','tenant_parent','tenant_news','tenant_journal','tenant_admin_actors','tenant_database_identity','admin_login_limits','admin_users') as $table) {
    $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
}
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$pdo->exec("CREATE TABLE tenant_database_identity (singleton_id TINYINT UNSIGNED NOT NULL PRIMARY KEY, website_code VARCHAR(64) NOT NULL, is_primary TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT INTO tenant_database_identity (singleton_id, website_code, is_primary) VALUES (1, 'onik', 0)");
$pdo->exec("CREATE TABLE admin_users (id BIGINT UNSIGNED NOT NULL PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT INTO admin_users (id) VALUES (41),(42)");
$pdo->exec("CREATE TABLE admin_login_limits (bucket_hash CHAR(64) NOT NULL PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE tenant_news (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    author_admin_id BIGINT UNSIGNED NULL,
    CONSTRAINT fk_test_news_author FOREIGN KEY (author_admin_id)
      REFERENCES admin_users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE tenant_journal (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    created_by BIGINT UNSIGNED NOT NULL,
    CONSTRAINT fk_test_journal_creator FOREIGN KEY (created_by)
      REFERENCES admin_users(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE tenant_parent (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE tenant_child (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    parent_id BIGINT UNSIGNED NULL,
    CONSTRAINT fk_test_internal_parent FOREIGN KEY (parent_id)
      REFERENCES tenant_parent(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");


$pdo->exec("INSERT INTO tenant_news (author_admin_id) VALUES (41)");
$pdo->exec("INSERT INTO tenant_journal (created_by) VALUES (42)");
$pdo->exec("INSERT INTO tenant_parent (id) VALUES (77)");
$pdo->exec("INSERT INTO tenant_child (parent_id) VALUES (77)");

$planner = new TenantActorMigrationPlanner();
$centralRejected = false;
try {
    $planner->build($centralPdo, 'onik');
} catch (RuntimeException $error) {
    $centralRejected = true;
}
if (!$centralRejected) {
    throw new RuntimeException('Planner accepted the central identity database as a tenant.');
}
$mismatchedRejected = false;
try {
    $planner->build($pdo, 'another-tenant');
} catch (RuntimeException $error) {
    $mismatchedRejected = true;
}
if (!$mismatchedRejected) {
    throw new RuntimeException('Planner accepted a mismatched tenant identity.');
}
$statements = $planner->build($pdo, 'onik');
if (count($statements) < 5) {
    throw new RuntimeException('Planner did not produce the expected actor FK migration plan.');
}
// Simulate interruption after the first FK conversion, then recover from metadata.
foreach (array_slice($statements, 0, 3) as $statement) {
    $pdo->exec($statement);
}
$recoveryStatements = $planner->build($pdo, 'onik');
if (count($recoveryStatements) >= count($statements)) {
    throw new RuntimeException('Partial migration recovery did not isolate remaining actor FKs.');
}
foreach ($recoveryStatements as $statement) {
    $pdo->exec($statement);
}

$fk = $pdo->query(
    "SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.REFERENCED_TABLE_NAME, r.DELETE_RULE, r.UPDATE_RULE
     FROM information_schema.KEY_COLUMN_USAGE k
     INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
       ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME
      AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME
     WHERE k.CONSTRAINT_SCHEMA=DATABASE()
       AND k.CONSTRAINT_NAME IN ('fk_test_news_author','fk_test_journal_creator','fk_test_internal_parent')
     ORDER BY k.CONSTRAINT_NAME"
)->fetchAll(PDO::FETCH_ASSOC);
$byName = array();
foreach ($fk as $row) {
    $byName[$row['CONSTRAINT_NAME']] = $row;
}
if (!isset($byName['fk_test_news_author']) || $byName['fk_test_news_author']['REFERENCED_TABLE_NAME'] !== 'tenant_admin_actors'
    || $byName['fk_test_news_author']['DELETE_RULE'] !== 'SET NULL'
    || $byName['fk_test_news_author']['UPDATE_RULE'] !== 'CASCADE') {
    throw new RuntimeException('SET NULL/CASCADE actor FK rules were not preserved.');
}
if (!isset($byName['fk_test_journal_creator']) || $byName['fk_test_journal_creator']['REFERENCED_TABLE_NAME'] !== 'tenant_admin_actors'
    || $byName['fk_test_journal_creator']['DELETE_RULE'] !== 'RESTRICT') {
    throw new RuntimeException('RESTRICT actor FK rule was not preserved.');
}
if (!isset($byName['fk_test_internal_parent']) || $byName['fk_test_internal_parent']['REFERENCED_TABLE_NAME'] !== 'tenant_parent'
    || $byName['fk_test_internal_parent']['DELETE_RULE'] !== 'CASCADE') {
    throw new RuntimeException('Tenant-internal FK was modified.');
}

$actorRows = $pdo->query("SELECT id, display_name, status FROM tenant_admin_actors ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
if (count($actorRows) !== 2 || $actorRows[0]['id'] != 41 || $actorRows[1]['id'] != 42) {
    throw new RuntimeException('Historical actor IDs were not preserved.');
}
if (strpos(implode(',', array_keys($actorRows[0])), 'password') !== false) {
    throw new RuntimeException('Credential-like actor data found in tenant reference table.');
}

$sync = new TenantAdminActorSynchronizer();
if (!$sync->syncOne($centralPdo, $pdo, 41, 'onik')) {
    throw new RuntimeException('Central actor sync failed for an existing central identity.');
}
$updated = $pdo->query("SELECT display_name,status FROM tenant_admin_actors WHERE id=41")->fetch(PDO::FETCH_ASSOC);
if ($updated['display_name'] !== 'Central Reviewer' || $updated['status'] !== 'active') {
    throw new RuntimeException('Actor sync did not copy current non-secret attribution fields.');
}
$centralPdo->exec("UPDATE admin_users SET status='disabled' WHERE id=41");
$sync->syncOne($centralPdo, $pdo, 41, 'onik');
$updated = $pdo->query("SELECT status FROM tenant_admin_actors WHERE id=41")->fetchColumn();
if ($updated !== 'inactive') {
    throw new RuntimeException('Disabled central actor was not deactivated in tenant reference table.');
}

$retirement = new TenantAuthenticationRetirementPlanner();
$nonEmptyRejected = false;
try {
    $retirement->build($pdo, 'onik');
} catch (RuntimeException $error) {
    $nonEmptyRejected = true;
}
if (!$nonEmptyRejected) {
    throw new RuntimeException('Non-empty tenant auth table was incorrectly approved for retirement.');
}
// The following deletion is confined to this disposable CI fixture after actor backfill.
$pdo->exec('DELETE FROM admin_users');
$retirementStatements = $retirement->build($pdo, 'onik');
if (count($retirementStatements) !== 2) {
    throw new RuntimeException('Expected empty central auth tables to be eligible for tenant retirement preview.');
}
foreach ($retirementStatements as $statement) {
    $pdo->exec($statement);
}
$tenantAdminUsers = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='admin_users'")->fetchColumn();
$centralAdminUsers = (int) $centralPdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='admin_users'")->fetchColumn();
if ($tenantAdminUsers !== 0 || $centralAdminUsers !== 1) {
    throw new RuntimeException('Tenant auth table retirement affected the central identity database.');
}

$secondPlan = $planner->build($pdo, 'onik');
foreach ($secondPlan as $statement) {
    $pdo->exec($statement);
}
$remaining = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
     WHERE CONSTRAINT_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME='admin_users'"
)->fetchColumn();
if ($remaining !== 0) {
    throw new RuntimeException('Actor migration replay left central Admin foreign keys behind.');
}
echo "PASS: actor FK conversion, historical attribution, delete/update rules, internal FK preservation, actor sync and replay.\n";
