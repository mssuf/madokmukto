<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$dsn = getenv('TENANT_PREVIEW_DSN');
$user = getenv('TENANT_PREVIEW_USER');
$password = getenv('TENANT_PREVIEW_PASSWORD');
$websiteCode = getenv('TENANT_PREVIEW_WEBSITE_CODE');
if (!$dsn || $user === false || $password === false || !$websiteCode) {
    fwrite(STDERR, "Set TENANT_PREVIEW_DSN, TENANT_PREVIEW_USER, TENANT_PREVIEW_PASSWORD and TENANT_PREVIEW_WEBSITE_CODE for a tenant database.\n");
    exit(2);
}

try {
    $pdo = new PDO($dsn, $user, $password, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ));
    require dirname(__DIR__) . '/includes/multi_tenant/TenantActorMigrationPlanner.php';
    $planner = new TenantActorMigrationPlanner();
    $statements = $planner->build($pdo, $websiteCode);

    echo "-- READ-ONLY PREVIEW. Nothing in this output was executed.\n";
    echo "-- Target database name is intentionally not printed.\n";
    echo "-- Statements: " . count($statements) . "\n\n";
    foreach ($statements as $statement) {
        echo rtrim($statement, ";") . ";\n\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, "Tenant actor migration preview failed: " . get_class($error) . "\n");
    exit(3);
}
