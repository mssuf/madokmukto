<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';

$cases = [
    ['super_admin', 'dashboard.view', true],
    ['admin', 'content.manage', true],
    ['editor', 'content.manage', true],
    ['accounts', 'content.manage', false],
    ['reviewer', 'community.view', true],
    ['reviewer', 'community.manage', false],
    ['accounts', 'finance.view', true],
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
