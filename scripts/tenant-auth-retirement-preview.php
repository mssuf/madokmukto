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
    fwrite(STDERR, "Tenant preview connection and expected website code are required.\n");
    exit(2);
}
try {
    $pdo = new PDO($dsn, $user, $password, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ));
    require dirname(__DIR__) . '/includes/multi_tenant/TenantAuthenticationRetirementPlanner.php';
    $planner = new TenantAuthenticationRetirementPlanner();
    $statements = $planner->build($pdo, $websiteCode);
    echo "-- READ-ONLY PREVIEW. No DROP statement was executed.\n";
    echo "-- Statements: " . count($statements) . "\n";
    foreach ($statements as $statement) {
        echo $statement . ";\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, "Tenant authentication retirement preview failed: " . get_class($error) . "\n");
    exit(3);
}
