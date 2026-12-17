<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';

$cases = [
    ['super_admin', 'dashboard.view', true],
    ['super_admin', 'development.progress.view', true],
    ['admin', 'development.progress.view', true],
    ['editor', 'development.progress.view', false],
    ['accounts', 'development.progress.view', false],
    ['reviewer', 'development.progress.view', false],
    ['super_admin', 'system.health.view', true],
    ['super_admin', 'backup.manage', true],
    ['admin', 'system.health.view', false],
    ['admin', 'backup.manage', false],
    ['editor', 'system.health.view', false],
    ['editor', 'backup.manage', false],
    ['accounts', 'system.health.view', false],
    ['accounts', 'backup.manage', false],
    ['reviewer', 'system.health.view', false],
    ['reviewer', 'backup.manage', false],
    ['super_admin', 'analytics.view', true],
    ['admin', 'analytics.view', true],
    ['editor', 'analytics.view', false],
    ['accounts', 'analytics.view', false],
    ['reviewer', 'analytics.view', false],
    ['admin', 'content.manage', true],
    ['editor', 'content.manage', true],
    ['accounts', 'content.manage', false],
    ['reviewer', 'community.view', true],
    ['reviewer', 'community.manage', false],
    ['editor', 'community.manage', true],
    ['reviewer', 'community.manage', false],
    ['super_admin', 'community.verify', true],
    ['super_admin', 'community.import', true],
    ['admin', 'community.import', false],
    ['editor', 'community.import', false],
    ['reviewer', 'community.import', false],
    ['accounts', 'community.import', false],
    ['admin', 'community.verify', true],
    ['reviewer', 'community.verify', true],
    ['editor', 'community.verify', false],
    ['accounts', 'community.verify', false],
    ['accounts', 'finance.view', true],
    ['super_admin', 'finance.account.manage', true],
    ['admin', 'finance.account.manage', true],
    ['accounts', 'finance.account.manage', false],
    ['accounts', 'finance.journal.create', true],
    ['reviewer', 'finance.journal.create', false],
    ['editor', 'finance.journal.create', false],
    ['accounts', 'finance.journal.review', false],
    ['admin', 'finance.journal.review', true],
    ['accounts', 'finance.trial_balance', true],
    ['reviewer', 'finance.trial_balance', false],
    ['reviewer', 'finance.view', false],
    ['accounts', 'finance.adjustment.request', true],
    ['accounts', 'finance.adjustment.review', false],
    ['accounts', 'donation.review', true],
    ['accounts', 'donation.channels.manage', false],
    ['admin', 'audit.view', true],
    ['reviewer', 'audit.view', false],
    ['reviewer', 'evidence.view', true],
    ['editor', 'evidence.view', false],
    ['super_admin', 'admin_users.manage', true],
    ['admin', 'admin_users.manage', false],
    ['super_admin', 'database.manage', true],
    ['admin', 'database.manage', false],
    ['super_admin', 'website.settings.manage', true],
    ['admin', 'website.settings.manage', true],
    ['editor', 'website.settings.manage', false],
    ['accounts', 'website.settings.manage', false],
    ['reviewer', 'website.settings.manage', false],
    ['super_admin', 'website.seo.manage', true],
    ['admin', 'website.seo.manage', true],
    ['editor', 'website.seo.manage', false],
    ['accounts', 'website.seo.manage', false],
    ['reviewer', 'website.seo.manage', false],
    ['super_admin', 'website.navigation.manage', true],
    ['admin', 'website.navigation.manage', true],
    ['editor', 'website.navigation.manage', false],
    ['accounts', 'website.navigation.manage', false],
    ['reviewer', 'website.navigation.manage', false],
    ['super_admin', 'homepage.content.manage', true],
    ['admin', 'homepage.content.manage', true],
    ['editor', 'homepage.content.manage', true],
    ['accounts', 'homepage.content.manage', false],
    ['reviewer', 'homepage.content.manage', false],
    ['super_admin', 'homepage.content.approve', true],
    ['admin', 'homepage.content.approve', true],
    ['editor', 'homepage.content.approve', false],
    ['accounts', 'homepage.content.approve', false],
    ['reviewer', 'homepage.content.approve', false],
    ['super_admin', 'homepage.content.publish', true],
    ['super_admin', 'founder.sources.manage', true],
    ['admin', 'founder.sources.manage', true],
    ['editor', 'founder.sources.manage', false],
    ['reviewer', 'founder.sources.manage', false],
    ['super_admin', 'founder.sources.review', true],
    ['admin', 'founder.sources.review', true],
    ['editor', 'founder.sources.review', true],
    ['reviewer', 'founder.sources.review', true],
    ['accounts', 'founder.sources.review', false],
    ['admin', 'homepage.content.publish', true],
    ['editor', 'homepage.content.publish', false],
    ['accounts', 'homepage.content.publish', false],
    ['reviewer', 'homepage.content.publish', false],
    ['unknown_role', 'dashboard.view', false],
    ['super_admin', 'unknown.permission', false],
];

foreach ($cases as $case) {
    list($role, $permission, $expected) = $case;
    $actual = admin_role_can($role, $permission);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: {$role} / {$permission}; expected " . ($expected ? 'allow' : 'deny') . "\n");
        exit(1);
    }
}
echo 'PASS: ' . count($cases) . " central RBAC permission cases\n";

$communitySource = file_get_contents(dirname(__DIR__) . '/admin/community-data.php');
if (!is_string($communitySource)) {
    fwrite(STDERR, "FAIL: community-data route source could not be read\\n");
    exit(1);
}
foreach ([
    "admin_require_permission(\$user, 'community.view')",
    "admin_role_can((string) \$user['role'], 'community.manage')",
    "admin_role_can((string) \$user['role'], 'community.verify')",
] as $requiredGate) {
    if (strpos($communitySource, $requiredGate) === false) {
        fwrite(STDERR, "FAIL: community route is missing central permission gate: {$requiredGate}\\n");
        exit(1);
    }
}
if (strpos($communitySource, "in_array((string)\$user['role']") !== false) {
    fwrite(STDERR, "FAIL: community route retains a hard-coded role allowlist\\n");
    exit(1);
}
echo "PASS: community route and action checks use the central RBAC policy\\n";

$importSource = file_get_contents(dirname(__DIR__) . '/admin/locality-import.php');
if (!is_string($importSource) || strpos($importSource, "community.import") === false) {
    fwrite(STDERR, "FAIL: locality import preview is missing its permission gate\\n");
    exit(1);
}
echo "PASS: locality import preview has a dedicated permission gate\\n";


$progressSource = file_get_contents(dirname(__DIR__) . '/admin/development-progress.php');
if (!is_string($progressSource) || strpos($progressSource, "admin_require_permission(\$user, 'development.progress.view')") === false) {
    fwrite(STDERR, "FAIL: development progress route is missing its server-side permission gate\\n");
    exit(1);
}
echo "PASS: development progress dashboard has a dedicated server-side permission gate\\n";
