<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/multi_tenant/TenantDatabaseConnectionManager.php';
require dirname(__DIR__) . '/includes/multi_tenant/WebsiteAccessPolicy.php';

$central = new PDO('sqlite::memory:');
$profiles = array(
    'primary' => array('host'=>'localhost','name'=>'central_db','user'=>'u','password'=>'p','charset'=>'utf8mb4','website_code'=>'primary'),
    'onik' => array('host'=>'localhost','name'=>'onik_db','user'=>'u','password'=>'p','charset'=>'utf8mb4','website_code'=>'onik'),
    'other' => array('host'=>'localhost','name'=>'other_db','user'=>'u','password'=>'p','charset'=>'utf8mb4','website_code'=>'other')
);
$connector = function ($profile) {
    return new PDO('sqlite::memory:');
};
$manager = new TenantDatabaseConnectionManager($central, 'localhost', 'central_db', $profiles, $connector);

$primary = array('id'=>1,'website_code'=>'primary','environment'=>'production','lifecycle_status'=>'active','database_profile_key'=>'primary');
$onik = array('id'=>2,'website_code'=>'onik','environment'=>'development','lifecycle_status'=>'active','database_profile_key'=>'onik');
$other = array('id'=>3,'website_code'=>'other','environment'=>'development','lifecycle_status'=>'active','database_profile_key'=>'other');

if ($manager->forWebsite($primary) !== $central) {
    throw new RuntimeException('Primary must reuse the existing central PDO.');
}
$onikPdo = $manager->forWebsite($onik);
$otherPdo = $manager->forWebsite($other);
if ($onikPdo === $central || $otherPdo === $central || $onikPdo === $otherPdo) {
    throw new RuntimeException('Cross-tenant PDO isolation failed.');
}
$onikPdo->exec('CREATE TABLE tenant_marker (value TEXT)');
$onikPdo->exec("INSERT INTO tenant_marker VALUES ('onik-only')");
$otherTables = $otherPdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='tenant_marker'")->fetchAll(PDO::FETCH_ASSOC);
if (count($otherTables) !== 0) {
    throw new RuntimeException('Data leaked between tenant databases.');
}

$policy = new WebsiteAccessPolicy();
if ($policy->allowsAction('editor', false, 'manage', 'view', true)) {
    throw new RuntimeException('Unassigned user was allowed to access a website.');
}
if ($policy->allowsAction('editor', true, 'view', 'manage', true)) {
    throw new RuntimeException('View-only assignment allowed management.');
}
if (!$policy->allowsAction('editor', true, 'operate', 'operate', true)) {
    throw new RuntimeException('Valid assigned action was unexpectedly denied.');
}

$denied = false;
try {
    $bad = $onik;
    $bad['database_profile_key'] = 'missing';
    $manager->forWebsite($bad);
} catch (RuntimeException $error) {
    $denied = true;
}
if (!$denied) {
    throw new RuntimeException('Unknown tenant profile was not denied.');
}

$denied = false;
try {
    $bad = $onik;
    $bad['database_profile_key'] = 'primary';
    $manager->forWebsite($bad);
} catch (RuntimeException $error) {
    $denied = true;
}
if (!$denied) {
    throw new RuntimeException('Non-primary website was allowed to reuse the central DB.');
}

$denied = false;
try {
    $bad = $onik;
    $bad['database_profile_key'] = 'other';
    $manager->forWebsite($bad);
} catch (RuntimeException $error) {
    $denied = true;
}
if (!$denied) {
    throw new RuntimeException('Website was allowed to select another website database profile.');
}
echo "PASS: Primary reuse, independent tenant PDOs, no cross-tenant table leakage and deny-by-default access.\n";
