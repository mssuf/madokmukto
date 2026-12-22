<?php
declare(strict_types=1);

$dsn = (string) getenv('PERSONAL_TEST_DSN');
$user = (string) getenv('PERSONAL_TEST_DB_USER');
$password = (string) getenv('PERSONAL_TEST_DB_PASSWORD');
if ($dsn === '' || $user === '') {
    fwrite(STDERR, "Missing isolated MySQL test configuration.\n");
    exit(1);
}
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
$statements = array();
foreach (array('035_personal_accounts.sql', '036_personal_account_services.sql') as $migrationFile) {
    $sql = file_get_contents(__DIR__ . '/../database/migrations/' . $migrationFile);
    if ($sql === false || trim($sql) === '') throw new RuntimeException('Migration is missing or empty: ' . $migrationFile);
    $statements = array_merge($statements, array_filter(array_map('trim', explode(';', $sql))));
}
foreach ($statements as $statement) {
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}
// Replay must be safe because both tables use CREATE TABLE IF NOT EXISTS.
foreach ($statements as $statement) {
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}
$tables = $pdo->query("SHOW TABLES LIKE 'personal_users'")->fetchAll();
$verificationTables = $pdo->query("SHOW TABLES LIKE 'personal_email_verifications'")->fetchAll();
$resetTables = $pdo->query("SHOW TABLES LIKE 'personal_password_resets'")->fetchAll();
$securityTables = $pdo->query("SHOW TABLES LIKE 'personal_security_events'")->fetchAll();
$notificationTables = $pdo->query("SHOW TABLES LIKE 'personal_notifications'")->fetchAll();
if (!$tables || !$verificationTables || !$resetTables || !$securityTables || !$notificationTables) throw new RuntimeException('Migration 035/036 did not create all required isolated account tables.');
$columns = $pdo->query("SHOW COLUMNS FROM personal_users")->fetchAll();
$columnNames = array_column($columns, 'Field');
foreach (array('id', 'display_name', 'email', 'password_hash', 'status', 'email_verified_at') as $required) {
    if (!in_array($required, $columnNames, true)) {
        throw new RuntimeException('Missing required personal_users column: ' . $required);
    }
}
$indexRows = $pdo->query("SHOW INDEX FROM personal_users WHERE Key_name='uq_personal_users_email'")->fetchAll();
if (!$indexRows) {
    throw new RuntimeException('Unique email index is missing.');
}
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("INSERT INTO personal_users (display_name,email,password_hash,status) VALUES (?,?,?,'pending')");
    $stmt->execute(array('CI Test Account', 'personal-ci-' . bin2hex(random_bytes(6)) . '@example.invalid', password_hash('CI-only-password-123', PASSWORD_DEFAULT)));
    $userId = (int) $pdo->lastInsertId();
    $tokenHash = hash('sha256', bin2hex(random_bytes(32)));
    $verify = $pdo->prepare('INSERT INTO personal_email_verifications (personal_user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))');
    $verify->execute(array($userId, $tokenHash));
    $delete = $pdo->prepare('DELETE FROM personal_users WHERE id=?');
    $delete->execute(array($userId));
    $count = $pdo->prepare('SELECT COUNT(*) FROM personal_email_verifications WHERE personal_user_id=?');
    $count->execute(array($userId));
    if ((int) $count->fetchColumn() !== 0) {
        throw new RuntimeException('Foreign-key cascade did not remove verification records.');
    }
    $pdo->rollBack();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}
echo "PASS: Migrations 035/036 fresh apply, replay, schema, unique email index and FK cascade.\n";
