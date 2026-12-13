#!/usr/bin/env bash
set -euo pipefail
page="admin/notifications.php"
auth="includes/admin_auth.php"
layout="includes/admin_layout.php"
migration="database/migrations/023_admin_notifications.sql"
grep -Fq "'notification.manage' => ['super_admin', 'admin']" "$auth"
grep -Fq "admin_role_can((string) \$user['role'], 'notification.manage')" "$page"
grep -Fq 'admin_verify_csrf()' "$page"
grep -Fq 'recipient_admin_id=?' "$page"
grep -Fq 'recipient_admin_id=:recipient' "$page"
grep -Fq 'read_at=COALESCE(read_at,NOW())' "$page"
grep -Fq 'read_at IS NULL' "$page"
grep -Fq 'admin_audit_required' "$page"
grep -Fq 'notificationCountStmt' "$layout"
grep -Fq 'admin-notification-link' "$layout"
grep -Fq 'ON DELETE CASCADE' "$migration"
grep -Fq 'ON DELETE SET NULL' "$migration"
grep -Fq '@media(max-width:640px)' assets/css/admin-notifications.css
grep -Fq 'RED TEAM ADMIN NOTIFICATION HEADER v12' assets/css/admin-design-system.css
echo "PASS: notification inbox recipient isolation, CSRF, RBAC, audit, unread badge and responsive UI contracts"
