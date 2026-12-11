#!/usr/bin/env bash
set -euo pipefail
check() {
  local file="$1" pattern="$2" label="$3"
  if ! grep -Eq "$pattern" "$file"; then echo "FAIL: $label ($file)"; exit 1; fi
  echo "PASS: $label"
}
for file in admin/contact-messages.php admin/gallery.php admin/finance.php admin/finance-adjustments.php admin/members.php admin/volunteers.php admin/news.php admin/activities.php admin/pages.php admin/users.php; do
  check "$file" 'admin_verify_csrf\(' "CSRF validation: $file"
  check "$file" 'REQUEST_METHOD.*POST' "POST handling: $file"
  check "$file" 'header\(.+Location:' "Post/Redirect/Get: $file"
done
check includes/admin_auth.php 'password_fingerprint' 'Session password fingerprint'
check includes/admin_auth.php 'hash_equals' 'Constant-time session fingerprint comparison'
check includes/admin_auth.php 'status.*active' 'Active account status check'
check admin/finance-adjustments.php 'beginTransaction\(' 'Finance correction transaction'
check admin/finance-adjustments.php 'FOR UPDATE' 'Finance correction row locking'
check admin/finance-adjustments.php 'reversal_transaction_id' 'Finance correction reversal fields'
check admin/gallery.php '5\*1024\*1024' 'Gallery upload size limit'
check admin/gallery.php 'finfo\(FILEINFO_MIME_TYPE\)' 'Gallery MIME inspection'
check admin/gallery.php 'getimagesize' 'Gallery image-content validation'
check admin/gallery.php 'random_bytes' 'Gallery randomized filename'
check admin/index.php 'session_regenerate_id\(true\)' 'Session ID rotation after login'
check admin/index.php 'information_schema.tables' 'Admin login database schema readiness check'
check admin/index.php 'databaseStatusText' 'Safe database readiness status on login page'
check admin/users.php 'strlen\(\$password\) < 6' 'Minimum admin password length'
check admin/users.php 'super_admin' 'Super Admin account-management gate'
check admin/finance.php "super_admin.*admin.*accounts" 'Finance role allowlist'
check admin/finance-report.php 'FILTER|createFromFormat' 'Finance report date validation'
check admin/audit-logs.php "super_admin.*admin" 'Audit log access restriction'
check includes/admin_auth.php 'admin_login_is_limited' 'Persistent login rate limiting helper'

check install.php 'PHP_AUTH_USER' 'Hosting-level HTTP Basic Authentication required'
check install.php 'REMOTE_USER' 'Hosting authenticated user fallback'
check install.php 'HTTPS' 'HTTPS-only installer access'
check install.php 'csrf' 'Installer CSRF token'
check install.php 'strlen\(\$password\) < 12' 'Initial Super Admin password minimum length'
check install.php 'password_hash\(\$password, PASSWORD_DEFAULT\)' 'Initial administrator password hashing'
check install.php 'SELECT COUNT\(\*\) FROM admin_users' 'Prevent duplicate initial administrator creation'
check install.php 'super_admin' 'Initial account receives Super Admin role'
check install.php 'installer\.lock' 'One-time installer lock file'
check install.php 'session_regenerate_id\(true\)' 'Installer session rotation'

check install.php "fopen.*'x'" 'Atomic one-time installer lock'
check install.php 'beginTransaction' 'Initial administrator transaction'
check install.php 'commit' 'Initial administrator transaction commit'
check install.php 'rollBack' 'Initial administrator transaction rollback'
check install.php 'glob\(' 'Installer discovers versioned database migrations'
check install.php 'migrationStatements' 'Installer executes database migration statements'
echo "All admin security contracts passed."

check database/schema.sql 'CREATE TABLE IF NOT EXISTS finance_adjustment_requests' 'Finance adjustment table in base schema'
check database/migrations/004_finance_adjustment_requests.sql 'CREATE TABLE IF NOT EXISTS finance_adjustment_requests' 'Versioned finance adjustment migration'
check admin/finance-adjustments.php 'CREATE TABLE IF NOT EXISTS finance_adjustment_requests' 'Existing-install finance adjustment table readiness'

check admin/index.php 'finance_adjustment_requests' 'Full database readiness includes finance corrections'
check admin/index.php 'media_gallery' 'Full database readiness includes gallery'
check contact.php 'public_csrf' 'Public contact form CSRF protection'
check contact.php 'contact_sent_at' 'Public contact form rate limiting'
check contact.php 'website' 'Public contact form honeypot'
check join.php 'public_csrf' 'Public membership form CSRF protection'
check join.php 'join_sent_at' 'Public membership form rate limiting'
check join.php 'website' 'Public membership form honeypot'
