<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/multi_tenant/WebsiteDomainResolver.php';
require dirname(__DIR__) . '/includes/multi_tenant/TenantDatabaseConnectionManager.php';
require dirname(__DIR__) . '/includes/multi_tenant/TenantRuntimeResolver.php';

$central = new PDO('sqlite::memory:');
$central->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$central->exec("CREATE TABLE websites (
    id INTEGER PRIMARY KEY, website_code TEXT, display_name TEXT, environment TEXT,
    lifecycle_status TEXT, database_profile_key TEXT
)");
$central->exec("CREATE TABLE website_domains (
    id INTEGER PRIMARY KEY, website_id INTEGER, hostname TEXT, domain_role TEXT,
    verification_status TEXT, ssl_status TEXT
)");
$central->exec("CREATE TABLE website_admin_access (
    id INTEGER PRIMARY KEY, website_id INTEGER, admin_user_id INTEGER,
    access_level TEXT, revoked_at TEXT
)");
$central->exec("INSERT INTO websites VALUES
    (2,'onik','Development','development','active','onik'),
    (3,'other','Other Development','development','active','other')");
$central->exec("INSERT INTO website_domains VALUES
    (1,2,'onik.madokmuktofoundation.com','primary','verified','active'),
    (2,3,'other.madokmuktofoundation.com','primary','verified','active')");
$central->exec("INSERT INTO website_admin_access VALUES (1,2,5,'operate',NULL)");

$profiles = array(
    'onik' => array('host'=>'localhost','name'=>'onik_db','user'=>'u','password'=>'p','charset'=>'utf8mb4','website_code'=>'onik'),
    'other' => array('host'=>'localhost','name'=>'other_db','user'=>'u','password'=>'p','charset'=>'utf8mb4','website_code'=>'other')
);
$connectCount = 0;
$connector = function ($profile) use (&$connectCount) {
    $connectCount++;
    return new PDO('sqlite::memory:');
};
$manager = new TenantDatabaseConnectionManager($central, 'localhost', 'central_db', $profiles, $connector);
$resolver = new TenantRuntimeResolver($central, new WebsiteDomainResolver(), $manager);

$denied = $resolver->resolveAdmin('onik.madokmuktofoundation.com', 99, 'editor', 'view', true);
if ($denied !== null || $connectCount !== 0) {
    throw new RuntimeException('Unassigned Admin reached tenant PDO selection.');
}

$denied = $resolver->resolveAdmin('onik.madokmuktofoundation.com', 5, 'editor', 'manage', true);
if ($denied !== null || $connectCount !== 0) {
    throw new RuntimeException('View/operate assignment bypassed required management level.');
}

$allowed = $resolver->resolveAdmin('onik.madokmuktofoundation.com', 5, 'editor', 'operate', true);
if (!is_array($allowed) || !$allowed['pdo'] instanceof PDO || $connectCount !== 1) {
    throw new RuntimeException('Valid centrally authorized website assignment was not resolved.');
}

$crossTenant = $resolver->resolveAdmin('other.madokmuktofoundation.com', 5, 'editor', 'view', true);
if ($crossTenant !== null || $connectCount !== 1) {
    throw new RuntimeException('Admin assignment leaked from onik to another website.');
}

$rbacDenied = $resolver->resolveAdmin('onik.madokmuktofoundation.com', 5, 'editor', 'operate', false);
if ($rbacDenied !== null || $connectCount !== 1) {
    throw new RuntimeException('Website assignment overrode a denied existing RBAC decision.');
}

$spoofed = $resolver->resolveAdmin('onik.madokmuktofoundation.com.evil.test', 5, 'editor', 'operate', true);
if ($spoofed !== null || $connectCount !== 1) {
    throw new RuntimeException('Unregistered spoofed host reached tenant PDO selection.');
}

$superAdmin = $resolver->resolveAdmin('other.madokmuktofoundation.com', 1, 'super_admin', 'manage', true);
if (!is_array($superAdmin) || $connectCount !== 2) {
    throw new RuntimeException('Super Admin with existing RBAC approval was not handled by the policy contract.');
}

echo "PASS: central RBAC and website assignment checked before tenant PDO selection; cross-tenant and spoofed-host access denied.\n";
