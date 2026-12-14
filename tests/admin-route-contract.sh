#!/usr/bin/env bash
set -euo pipefail
# Every route exposed by the shared navigation must resolve to a real page.
nav_pages=(
  dashboard.php members.php volunteers.php organization.php community-data.php notices.php notifications.php news.php activities.php
  campaigns.php pages.php gallery.php finance.php donation-payments.php finance-report.php
  finance-reconciliation.php finance-adjustments.php contact-messages.php audit-logs.php
  audit-integrity.php users.php database-update.php system-health.php backup-operations.php analytics.php accounts.php vouchers.php trial-balance.php site-settings.php site-menu.php homepage-builder.php seo-settings.php
)
for page in "${nav_pages[@]}"; do
  test -f "admin/$page" || { echo "FAIL: navigation target missing: admin/$page"; exit 1; }
  grep -Fq "'$page'" includes/admin_layout.php || { echo "FAIL: navigation target not registered: $page"; exit 1; }
done
# Dashboard shortcuts must also resolve to real local pages.
dashboard_pages=(account.php members.php volunteers.php organization.php notices.php notifications.php news.php activities.php campaigns.php community-data.php pages.php gallery.php donation-payments.php finance.php finance-report.php finance-reconciliation.php finance-adjustments.php audit-logs.php audit-integrity.php users.php database-update.php contact-messages.php site-settings.php site-menu.php homepage-builder.php seo-settings.php system-health.php backup-operations.php accounts.php vouchers.php trial-balance.php)
for page in "${dashboard_pages[@]}"; do
  test -f "admin/$page" || { echo "FAIL: dashboard target missing: admin/$page"; exit 1; }
  grep -Fq "href=\"$page\"" admin/dashboard.php || { echo "FAIL: dashboard shortcut missing: $page"; exit 1; }
done
grep -Fq 'community.view' admin/dashboard.php
grep -Fq 'if ($canCommunity)' admin/dashboard.php
grep -Fq "finance-reconciliation.php" admin/dashboard.php
grep -Fq "audit-integrity.php" admin/dashboard.php
grep -Fq "dashboardRoleLabel" admin/dashboard.php
grep -Fq "'021' => '021_notices_management.sql'" admin/database-update.php
grep -Fq "'021' => ['notices']" admin/database-update.php
grep -Fq "'028' => '028_backup_operations.sql'" admin/database-update.php
grep -Fq "'028' => ['backup_operations', 'backup_restore_tests']" admin/database-update.php
test -f database/migrations/028_backup_operations.sql
test -f database/migrations/021_notices_management.sql
test -f database/migrations/022_organization_structure.sql
test -f database/migrations/023_admin_notifications.sql
test -f database/migrations/024_visitor_analytics.sql
grep -Fq "'024' => '024_visitor_analytics.sql'" admin/database-update.php
grep -Fq "'024' => ['visitor_events', 'visitor_sessions']" admin/database-update.php
grep -Fq "'025' => '025_site_menu_management.sql'" admin/database-update.php
grep -Fq "'025' => ['site_menu_items']" admin/database-update.php
test -f database/migrations/025_site_menu_management.sql
test -f admin/site-menu.php
test -f admin/homepage-builder.php
grep -Fq "'homepage-builder.php'" includes/admin_layout.php
grep -Fq "'023' => '023_admin_notifications.sql'" admin/database-update.php
grep -Fq "'023' => ['admin_notifications']" admin/database-update.php
grep -Fq 'CREATE TABLE IF NOT EXISTS admin_notifications' database/migrations/023_admin_notifications.sql
grep -Fq "'022' => '022_organization_structure.sql'" admin/database-update.php
grep -Fq "'022' => ['departments', 'committee_members']" admin/database-update.php
grep -Fq 'CREATE TABLE IF NOT EXISTS departments' database/migrations/022_organization_structure.sql
grep -Fq 'CREATE TABLE IF NOT EXISTS committee_members' database/migrations/022_organization_structure.sql
grep -Fq 'CREATE TABLE IF NOT EXISTS notices' database/migrations/021_notices_management.sql
echo "PASS: notice route, migration registration and dashboard shortcut resolve"
test -f notices.php
test -f notice.php
test -f organization.php
grep -Fq "'href'=>'notices.php'" includes/site_menu.php
grep -Fq "'href'=>'organization.php'" includes/site_menu.php
grep -Fq "'notices.php', 'organization.php'" sitemap.php || grep -Fq "'organization.php'" sitemap.php
echo "PASS: public Notices and Organization routes, navigation and sitemap integration resolve"

grep -Fq "preg_match('/^\\d{4}-\\d{2}-\\d{2}$/" admin/finance-reconciliation.php
echo "PASS: reconciliation accepts standard YYYY-MM-DD date patterns"

# Website and platform control modules must be discoverable from the dashboard
# only when the current Admin role holds their existing module permission.
grep -Fq "admin_role_can(\$role, 'website.settings.manage')" admin/dashboard.php
grep -Fq "admin_role_can(\$role, 'website.navigation.manage')" admin/dashboard.php
grep -Fq "admin_role_can(\$role, 'homepage.content.manage')" admin/dashboard.php
grep -Fq "admin_role_can(\$role, 'website.seo.manage')" admin/dashboard.php
grep -Fq "admin_role_can(\$role, 'system.health.view')" admin/dashboard.php
grep -Fq "admin_role_can(\$role, 'backup.manage')" admin/dashboard.php
grep -Fq 'if ($canWebsiteSettings):' admin/dashboard.php
grep -Fq 'if ($canNavigationManage):' admin/dashboard.php
grep -Fq 'if ($canHomepageBuilder):' admin/dashboard.php
grep -Fq 'if ($canSeoManage):' admin/dashboard.php
grep -Fq 'if ($canSystemHealth):' admin/dashboard.php
grep -Fq 'if ($canBackupManage):' admin/dashboard.php
echo "PASS: website and platform control dashboard shortcuts follow existing RBAC permissions"
