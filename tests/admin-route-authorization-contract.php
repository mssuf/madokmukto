<?php
declare(strict_types=1);

/**
 * Source-level authorization regression contract for Admin routes.
 * This does not replace authenticated staging tests or object-level checks.
 */
$root = dirname(__DIR__);
$routes = [
    'accounts.php' => ["admin_require_permission(\$user, 'finance.account.manage')"],
    'activities.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'analytics-live.php' => ["admin_require_permission(\$user, 'analytics.view')"],
    'analytics.php' => ["admin_require_permission(\$user, 'analytics.view')"],
    'audit-integrity.php' => ["admin_require_permission(\$user, 'audit.view')"],
    'audit-logs.php' => ["admin_require_permission(\$user, 'audit.view')"],
    'campaigns.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'community-data.php' => [
        "admin_require_permission(\$user, 'community.view')",
        "admin_role_can((string) \$user['role'], 'community.manage')",
        "admin_role_can((string) \$user['role'], 'community.verify')",
    ],
    'contact-messages.php' => ["admin_require_permission(\$user, 'contact.manage')"],
    'database-update.php' => ["admin_require_permission(\$user, 'database.manage')"],
    'evidence-download.php' => ["admin_require_permission(\$user, 'evidence.view')"],
    'founder-sources.php' => ["admin_require_permission(\$user, 'founder.sources.review')", "admin_verify_csrf()", "admin_audit_required("],
    'finance-reconciliation.php' => ["admin_require_permission(\$user, 'finance.view')"],
    'finance-report.php' => ["admin_require_permission(\$user, 'finance.view')"],
    'finance.php' => [
        "admin_require_permission(\$user, 'finance.view')",
        "admin_role_can((string) \$user['role'], 'finance.journal.create')",
    ],
    'gallery.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'members.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'news.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'notices.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'organization.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'pages.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'receipt.php' => ["admin_require_permission(\$user, 'finance.view')"],
    'trial-balance.php' => ["admin_require_permission(\$user, 'finance.trial_balance')"],
    'users.php' => ["admin_require_permission(\$user, 'admin_users.manage')"],
    'system-health.php' => ["admin_require_permission(\$user, 'system.health.view')"],
    'backup-operations.php' => ["admin_require_permission(\$user, 'backup.manage')", "admin_verify_csrf()", "admin_audit_required("],
    'backup-operations.php' => ["admin_require_permission(\$user, 'backup.manage')", "admin_verify_csrf()", "admin_audit_required("],
    'site-settings.php' => ["admin_require_permission(\$user, 'website.settings.manage')", "admin_verify_csrf()", "admin_audit_required(\$pdo"],
    'seo-settings.php' => ["admin_require_permission(\$user, 'website.seo.manage')", "admin_verify_csrf()", "admin_audit_required(\$pdo"],
    'homepage-builder.php' => ["admin_require_permission(\$user, 'homepage.content.manage')", "admin_verify_csrf()", "admin_audit_required("],
    'site-menu.php' => ["admin_require_permission(\$user, 'website.navigation.manage')", "admin_verify_csrf()", "admin_audit_required(\$pdo"],
    'volunteers.php' => ["admin_require_permission(\$user, 'content.manage')"],
    'donation-payments.php' => [
        "\$canManage=admin_role_can(\$role,'donation.channels.manage')",
        "\$canReview=admin_role_can(\$role,'donation.review')",
        "if(!\$canManage)throw",
    ],
    'finance-adjustments.php' => [
        "\$canRequest = admin_role_can(\$role, 'finance.adjustment.request')",
        "\$canReview = admin_role_can(\$role, 'finance.adjustment.review')",
        "\$action === 'request' && \$canRequest",
        "\$action === 'approve' || \$action === 'reject') && \$canReview",
    ],
    'notifications.php' => [
        "\$canManageNotifications = admin_role_can((string) \$user['role'], 'notification.manage')",
        "\$action === 'send' && \$canManageNotifications",
    ],
    'vouchers.php' => [
        "\$canCreate = admin_role_can((string)\$user['role'],'finance.journal.create')",
        "\$canReview = admin_role_can((string)\$user['role'],'finance.journal.review')",
        "\$action === 'create' && \$canCreate",
        "\$action === 'approve' || \$action === 'reject') && \$canReview",
    ],
];

foreach ($routes as $route => $requiredGates) {
    $path = $root . '/admin/' . $route;
    $source = is_file($path) ? file_get_contents($path) : false;
    if (!is_string($source)) {
        fwrite(STDERR, "FAIL: missing or unreadable Admin route: {$route}\n");
        exit(1);
    }
    if (strpos($source, 'admin_require_login()') === false) {
        fwrite(STDERR, "FAIL: {$route} does not require an authenticated Admin session\n");
        exit(1);
    }
    foreach ($requiredGates as $gate) {
        if (strpos($source, $gate) === false) {
            fwrite(STDERR, "FAIL: {$route} is missing expected permission gate: {$gate}\n");
            exit(1);
        }
    }
    if (strpos($source, "\$_SERVER['REQUEST_METHOD']") !== false
        && strpos($source, "'POST'") !== false
        && strpos($source, 'admin_verify_csrf()') === false) {
        fwrite(STDERR, "FAIL: {$route} has a POST handler without a visible CSRF verification call\n");
        exit(1);
    }
}

$loginPath = $root . '/admin/index.php';
$loginSource = is_file($loginPath) ? file_get_contents($loginPath) : false;
$loginGates = [
    'password_verify(',
    'session_regenerate_id(true)',
    "\$_SESSION['admin_user'] =",
    "\$_SESSION['admin_csrf'] = bin2hex(random_bytes(32))",
];
if (!is_string($loginSource)) {
    fwrite(STDERR, "FAIL: missing or unreadable Admin login route\n");
    exit(1);
}
foreach ($loginGates as $gate) {
    if (strpos($loginSource, $gate) === false) {
        fwrite(STDERR, "FAIL: login route is missing authentication/session rotation control: {$gate}\n");
        exit(1);
    }
}
if (strpos($loginSource, 'session_regenerate_id(true)') > strpos($loginSource, "\$_SESSION['admin_user'] =")) {
    fwrite(STDERR, "FAIL: login session ID must rotate before authenticated session data is stored\n");
    exit(1);
}

$logoutPath = $root . '/admin/logout.php';
$logoutSource = is_file($logoutPath) ? file_get_contents($logoutPath) : false;
$logoutGates = [
    "\$_SERVER['REQUEST_METHOD'] !== 'POST'",
    'admin_verify_csrf()',
    '$_SESSION = []',
    'session_destroy()',
    'setcookie(',
];
if (!is_string($logoutSource)) {
    fwrite(STDERR, "FAIL: missing or unreadable Admin logout route\n");
    exit(1);
}
foreach ($logoutGates as $gate) {
    if (strpos($logoutSource, $gate) === false) {
        fwrite(STDERR, "FAIL: logout route is missing session/CSRF protection: {$gate}\n");
        exit(1);
    }
}

echo 'PASS: ' . count($routes) . " Admin route authorization and visible CSRF + login/logout session contracts\n";
echo "NOTE: source contracts do not prove runtime/session/object-level authorization.\n";
