<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_auth.php';

$roles = ['super_admin', 'admin', 'editor', 'accounts', 'reviewer'];
$grants = [
    'dashboard.view' => ['super_admin', 'admin', 'editor', 'accounts', 'reviewer'],
    'development.progress.view' => ['super_admin', 'admin'],
    'system.health.view' => ['super_admin'],
    'backup.manage' => ['super_admin'],
    'analytics.view' => ['super_admin', 'admin'],
    'notification.manage' => ['super_admin', 'admin'],
    'content.manage' => ['super_admin', 'admin', 'editor'],
    'community.view' => ['super_admin', 'admin', 'editor', 'reviewer'],
    'community.manage' => ['super_admin', 'admin', 'editor'],
    'community.verify' => ['super_admin', 'admin', 'reviewer'],
    'community.import' => ['super_admin'],
    'finance.view' => ['super_admin', 'admin', 'accounts'],
    'finance.account.manage' => ['super_admin', 'admin'],
    'finance.journal.create' => ['super_admin', 'admin', 'accounts'],
    'finance.journal.review' => ['super_admin', 'admin'],
    'finance.trial_balance' => ['super_admin', 'admin', 'accounts'],
    'finance.adjustment.request' => ['super_admin', 'admin', 'accounts'],
    'finance.adjustment.review' => ['super_admin', 'admin'],
    'donation.review' => ['super_admin', 'admin', 'accounts'],
    'donation.channels.manage' => ['super_admin', 'admin'],
    'audit.view' => ['super_admin', 'admin'],
    'contact.manage' => ['super_admin', 'admin'],
    'evidence.view' => ['super_admin', 'admin', 'reviewer'],
    'admin_users.manage' => ['super_admin'],
    'database.manage' => ['super_admin'],
    'website.settings.manage' => ['super_admin', 'admin'],
    'website.seo.manage' => ['super_admin', 'admin'],
    'website.navigation.manage' => ['super_admin', 'admin'],
    'homepage.content.manage' => ['super_admin', 'admin', 'editor'],
    'homepage.content.approve' => ['super_admin', 'admin'],
    'homepage.content.publish' => ['super_admin', 'admin'],
    'founder.sources.manage' => ['super_admin', 'admin'],
    'founder.sources.review' => ['super_admin', 'admin', 'editor', 'reviewer'],
];

// Exhaustively compare every known role/permission pair with the central policy.
$authSource = file_get_contents(dirname(__DIR__) . '/includes/admin_auth.php');
if (!is_string($authSource)) {
    fwrite(STDERR, "FAIL: central Admin authorization source could not be read\\n");
    exit(1);
}
foreach (array_keys($grants) as $permission) {
    if (substr_count($authSource, "'" . $permission . "' =>") !== 1) {
        fwrite(STDERR, "FAIL: central policy must declare {$permission} exactly once\\n");
        exit(1);
    }
}

$policyStart = strpos($authSource, 'function admin_role_can(');
$policyEnd = strpos($authSource, 'return isset($grants[$permission])', $policyStart === false ? 0 : $policyStart);
if ($policyStart === false || $policyEnd === false) {
    fwrite(STDERR, "FAIL: central permission grant map could not be isolated\\n");
    exit(1);
}
$policyBlock = substr($authSource, $policyStart, $policyEnd - $policyStart);
preg_match_all("/^\\s*'([^']+)'\\s*=>\\s*\\[/m", $policyBlock, $policyMatches);
$actualPermissions = array_values(array_unique($policyMatches[1] ?? []));
$expectedPermissions = array_keys($grants);
sort($actualPermissions);
sort($expectedPermissions);
if ($actualPermissions !== $expectedPermissions) {
    fwrite(STDERR, "FAIL: test permission inventory does not exactly match the central grant map\\n");
    fwrite(STDERR, 'Missing from test: ' . implode(', ', array_diff($actualPermissions, $expectedPermissions)) . "\\n");
    fwrite(STDERR, 'Missing from policy: ' . implode(', ', array_diff($expectedPermissions, $actualPermissions)) . "\\n");
    exit(1);
}

$checked = 0;
foreach ($grants as $permission => $allowedRoles) {
    foreach ($roles as $role) {
        $expected = in_array($role, $allowedRoles, true);
        $actual = admin_role_can($role, $permission);
        if ($actual !== $expected) {
            fwrite(STDERR, "FAIL: {$role} / {$permission}; expected " . ($expected ? 'allow' : 'deny') . "\n");
            exit(1);
        }
        $checked++;
    }
}
foreach ($roles as $role) {
    if (admin_role_can($role, 'rbac.unknown.permission')) {
        fwrite(STDERR, "FAIL: unknown permission was granted to {$role}\n");
        exit(1);
    }
}
foreach (array_keys($grants) as $permission) {
    if (admin_role_can('unknown_role', $permission)) {
        fwrite(STDERR, "FAIL: unknown role was granted {$permission}\n");
        exit(1);
    }
}
echo "PASS: {$checked} role/permission combinations and default-deny cases\n";

// Every PHP file under admin/ must be explicitly classified below. This makes
// newly-added routes fail closed in CI until their auth/permission policy is declared.
$routes = [
    'accounts.php' => ["admin_require_permission(\$user, 'finance.account.manage')"],
    'activities.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'analytics-live.php' => ["admin_require_permission(\$user, 'analytics.view')"],
    'analytics.php' => ["admin_require_permission(\$user, 'analytics.view')"],
    'audit-integrity.php' => ["admin_require_permission(\$user, 'audit.view')"],
    'audit-logs.php' => ["admin_require_permission(\$user, 'audit.view')"],
    'backup-operations.php' => ["admin_require_permission(\$user, 'backup.manage')"],
    'campaigns.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'community-data.php' => [
        "admin_require_permission(\$user, 'community.view')",
        "admin_role_can((string) \$user['role'], 'community.manage')",
        "admin_role_can((string) \$user['role'], 'community.verify')",
    ],
    'contact-messages.php' => ["admin_require_permission(\$user, 'contact.manage')"],
    'database-preflight.php' => ["admin_require_permission(\$user, 'database.manage')"],
    'database-update.php' => ["admin_require_permission(\$user, 'database.manage')"],
    'development-progress.php' => ["admin_require_permission(\$user, 'development.progress.view')"],
    'donation-payments.php' => [
        "admin_role_can(\$role,'donation.channels.manage')",
        "admin_role_can(\$role,'donation.review')",
    ],
    'evidence-download.php' => ["admin_require_permission(\$user, 'evidence.view')"],
    'finance-adjustments.php' => [
        "admin_role_can(\$role, 'finance.adjustment.request')",
        "admin_role_can(\$role, 'finance.adjustment.review')",
    ],
    'finance-reconciliation.php' => ["admin_require_permission(\$user, 'finance.view')"],
    'finance-report.php' => ["admin_require_permission(\$user, 'finance.view')"],
    'finance.php' => [
        "admin_require_permission(\$user, 'finance.view')",
        "admin_role_can((string) \$user['role'], 'finance.journal.create')",
    ],
    'founder-sources.php' => [
        "admin_require_permission(\$user, 'founder.sources.review')",
        "admin_role_can(\$role, 'founder.sources.manage')",
    ],
    'gallery.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'homepage-builder.php' => [
        "admin_require_permission(\$user, 'homepage.content.manage')",
        "admin_role_can(\$role, 'homepage.content.approve')",
        "admin_role_can(\$role, 'homepage.content.publish')",
    ],
    'locality-import.php' => ["admin_require_permission(\$user, 'community.import')"],
    'members.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'news.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'notices.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'notifications.php' => ["admin_role_can((string) \$user['role'], 'notification.manage')"],
    'organization.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'pages.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'receipt.php' => ["admin_require_permission(\$user, 'finance.view')"],
    'seo-settings.php' => ["admin_require_permission(\$user, 'website.seo.manage')"],
    'site-menu.php' => ["admin_require_permission(\$user, 'website.navigation.manage')"],
    'site-settings.php' => ["admin_require_permission(\$user, 'website.settings.manage')"],
    'system-health.php' => ["admin_require_permission(\$user, 'system.health.view')"],
    'trial-balance.php' => ["admin_require_permission(\$user, 'finance.trial_balance')"],
    'users.php' => ["admin_require_permission(\$user, 'admin_users.manage')"],
    'volunteers.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'vouchers.php' => [
        "admin_role_can((string)\$user['role'],'finance.journal.create')",
        "admin_role_can((string)\$user['role'],'finance.journal.review')",
    ],
];
$authOnly = ['account.php', 'dashboard.php'];
$logoutOnly = ['logout.php'];
$loginOnly = ['index.php'];

$expectedFiles = array_merge(array_keys($routes), $authOnly, $logoutOnly, $loginOnly);
sort($expectedFiles);
$actualFiles = array_map('basename', glob(dirname(__DIR__) . '/admin/*.php') ?: []);
sort($actualFiles);
if ($actualFiles !== $expectedFiles) {
    fwrite(STDERR, "FAIL: Admin route inventory changed; classify every route explicitly.\n");
    fwrite(STDERR, 'Expected: ' . implode(', ', $expectedFiles) . "\n");
    fwrite(STDERR, 'Actual: ' . implode(', ', $actualFiles) . "\n");
    exit(1);
}

$root = dirname(__DIR__) . '/admin/';
foreach ($routes as $route => $gates) {
    $source = file_get_contents($root . $route);
    if (!is_string($source) || strpos($source, 'admin_require_login()') === false) {
        fwrite(STDERR, "FAIL: {$route} does not require an authenticated Admin session\n");
        exit(1);
    }
    foreach ($gates as $gate) {
        if (strpos($source, $gate) === false) {
            fwrite(STDERR, "FAIL: {$route} is missing permission/action gate: {$gate}\n");
            exit(1);
        }
    }
    if (strpos($source, "\$_SERVER['REQUEST_METHOD']") !== false
        && strpos($source, "'POST'") !== false
        && strpos($source, 'admin_verify_csrf()') === false) {
        fwrite(STDERR, "FAIL: {$route} has a POST handler without visible CSRF verification\n");
        exit(1);
    }
}
foreach ($authOnly as $route) {
    $source = file_get_contents($root . $route);
    if (!is_string($source) || strpos($source, 'admin_require_login()') === false) {
        fwrite(STDERR, "FAIL: {$route} must require an authenticated Admin session\n");
        exit(1);
    }
}
foreach ($logoutOnly as $route) {
    $source = file_get_contents($root . $route);
    $csrfGuard = "if (\$_SERVER['REQUEST_METHOD'] !== 'POST' || !admin_verify_csrf())";
    $guardPosition = is_string($source) ? strpos($source, $csrfGuard) : false;
    $destroyPosition = is_string($source) ? strpos($source, 'session_destroy()') : false;
    if ($guardPosition === false || $destroyPosition === false || $guardPosition >= $destroyPosition) {
        fwrite(STDERR, "FAIL: {$route} must reject invalid CSRF before session destruction.\n");
        exit(1);
    }
}
$loginSource = file_get_contents($root . 'index.php');
foreach (['password_verify(', 'session_regenerate_id(true)'] as $gate) {
    if (!is_string($loginSource) || strpos($loginSource, $gate) === false) {
        fwrite(STDERR, "FAIL: Admin login is missing {$gate}\n");
        exit(1);
    }
}
echo 'PASS: ' . count($routes) . ' permission-gated routes, ' . count($authOnly) . " authenticated-only routes, " . count($logoutOnly) . " CSRF-protected logout route and login entry\n";
echo "NOTE: source contracts complement, but do not replace, authenticated HTTP and object-level tests.\n";
