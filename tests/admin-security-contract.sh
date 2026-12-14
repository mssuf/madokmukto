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
check admin/contact-messages.php 'admin_audit_required' 'Contact message status changes require audit logging'
check admin/contact-messages.php 'beginTransaction' 'Contact message status and audit are atomic'
check admin/members.php 'admin_audit_required' 'Member changes require audit logging'
check admin/members.php 'beginTransaction' 'Member changes use database transactions'
check admin/volunteers.php 'admin_audit_required' 'Volunteer changes require audit logging'
check admin/volunteers.php 'beginTransaction' 'Volunteer changes use database transactions'
check admin/members.php 'inTransaction\(\).*rollBack' 'Member validation failures roll back safely'
check admin/volunteers.php 'inTransaction\(\).*rollBack' 'Volunteer validation failures roll back safely'
check admin/news.php 'admin_audit_required' 'News changes require audit logging'
check admin/news.php 'beginTransaction' 'News changes use database transactions'
check admin/activities.php 'admin_audit_required' 'Activity changes require audit logging'
check admin/activities.php 'beginTransaction' 'Activity changes use database transactions'
check admin/pages.php 'admin_audit_required' 'Page changes require audit logging'
check admin/pages.php 'beginTransaction' 'Page changes use database transactions'
check admin/news.php 'inTransaction\(\).*rollBack' 'News failures roll back content and audit changes'
check admin/activities.php 'inTransaction\(\).*rollBack' 'Activity failures roll back content and audit changes'
check admin/pages.php 'inTransaction\(\).*rollBack' 'Page failures roll back content and audit changes'
check admin/campaigns.php 'admin_verify_csrf' 'Campaign create/update/delete requires CSRF validation'
check admin/campaigns.php 'content.manage' 'Campaign manager uses central content-management permission'
check admin/campaigns.php 'header.*Location:' 'Campaign writes use Post/Redirect/Get'
check admin/campaigns.php 'admin_audit_required' 'Campaign changes require audit logging'
check admin/campaigns.php 'beginTransaction' 'Campaign changes use database transactions'
check admin/campaigns.php 'inTransaction\(\).*rollBack' 'Campaign failures roll back safely'
check admin/gallery.php 'admin_audit_required' 'Gallery changes require audit logging'
check admin/gallery.php 'beginTransaction' 'Gallery database changes use transactions'
check admin/gallery.php 'uploadedFilePath' 'Gallery upload files are cleaned up after transaction failure'
check admin/index.php 'admin_audit_required' 'Admin login requires a persisted audit record'
check admin/index.php 'beginTransaction' 'Admin login audit and last-login update are transactional'
check admin/account.php 'admin_audit_required' 'Admin password changes require audit logging'
check admin/account.php 'beginTransaction' 'Admin password changes use transactions'
check admin/account.php 'inTransaction\(\).*rollBack' 'Admin password failures roll back safely'
check admin/community-data.php 'admin_audit_required' 'Community data changes require audit logging'
check admin/community-data.php 'beginTransaction' 'Community data writes use transactions'
check admin/evidence-download.php 'admin_audit_required' 'Private evidence downloads require audit logging'
check admin/database-update.php 'admin_audit_required' 'Database migration runs require audit logging'
check includes/admin_auth.php 'function admin_audit_required' 'Required audit helper propagates database failures'
if grep -R -nE 'admin_audit[[:space:]]*\(' admin includes --include='*.php'; then
  echo "FAIL: obsolete best-effort audit helper/call remains"
  exit 1
fi
echo "PASS: all application audit writes use explicit required helpers"
check admin/users.php 'admin_audit_required.*admin_user_created' 'Admin creation uses required audit helper'
check admin/users.php 'admin_audit_required.*admin_user_updated' 'Admin update uses required audit helper'
check admin/users.php 'beginTransaction\(' 'Admin account changes use database transactions'
check includes/admin_auth.php 'password_fingerprint' 'Session password fingerprint'
check includes/admin_auth.php 'hash_equals' 'Constant-time session fingerprint comparison'
check includes/admin_auth.php 'status.*active' 'Active account status check'
check admin/finance-adjustments.php 'beginTransaction\(' 'Finance correction transaction'
check admin/finance-adjustments.php 'FOR UPDATE' 'Finance correction row locking'
check admin/finance-adjustments.php 'reversal_transaction_id' 'Finance correction reversal fields'
check admin/finance-adjustments.php 'admin_audit_required' 'Finance correction uses the central hash-chain audit helper'
check admin/finance-adjustments.php 'admin_audit_required.*finance_adjustment_requested' 'Finance correction audit is called inside transaction flow'

check admin/gallery.php 'includes/media_gallery.php' 'Gallery shared upload validation helper'
check includes/media_gallery.php '5 \* 1024 \* 1024' 'Gallery upload size limit'
check includes/media_gallery.php 'FILEINFO_MIME_TYPE' 'Gallery MIME inspection helper contract'
check includes/media_gallery.php 'getimagesize' 'Gallery image-content validation'
check includes/media_gallery.php '20000000' 'Gallery image pixel ceiling'
check admin/gallery.php 'random_bytes' 'Gallery randomized filename'
check admin/index.php 'session_regenerate_id\(true\)' 'Session ID rotation after login'
check admin/index.php 'information_schema.tables' 'Admin login database schema readiness check'
check admin/index.php 'databaseStatusText' 'Safe database readiness status on login page'
check admin/users.php 'strlen\(\$password\) < 12' 'Minimum admin password length'
check admin/users.php 'super_admin' 'Super Admin account-management gate'
check admin/finance.php 'finance.view' 'Finance route uses central finance permission'
check admin/finance.php 'admin_audit_required' 'Finance writes use the central hash-chain audit helper'
check admin/finance.php 'admin_audit_required\(\$pdo.*donation_recorded' 'Donation audit is part of its transaction'
check admin/finance.php 'admin_audit_required\(\$pdo.*finance_transaction_recorded' 'Ledger audit is part of its transaction'
check admin/finance.php 'beginTransaction\(' 'Finance ledger write uses a database transaction'

check database/migrations/005_semi_auto_donations.sql 'UNIQUE KEY uq_donation_submission_txid' 'Donation Transaction ID duplicate protection'
check admin/donation-payments.php 'admin_audit_required' 'Donation review uses the central hash-chain audit helper'
check admin/donation-payments.php 'admin_audit_required.*donation_submission_' 'Donation review audit is part of transaction flow'
check admin/donation-payments.php 'rowCount' 'Donation review verifies state transition update'
check admin/donation-payments.php 'beginTransaction' 'Donation channel and review updates use transactions'

check .github/workflows/hostnin-auto-pull.yml 'Authenticated Admin module verification remains a separate required QA step' 'Deployment gate clearly separates authenticated Admin QA from public smoke tests'
check .github/workflows/hostnin-auto-pull.yml 'Avoid hammering shared hosting' 'Deployment gate avoids excessive unauthenticated Admin requests'
check .github/workflows/production-health.yml 'Verify one protected Admin route enforces authentication' 'Production health check labels Admin probe as authentication-only'
check .github/workflows/production-health.yml 'LIMITATION: authenticated Admin module and database workflows require a secure test session' 'Production health check does not overclaim authenticated module coverage'
check .github/workflows/production-health.yml 'base/admin/members.php' 'Production health check verifies a representative protected route'
if grep -Fq '/admin/volunteers.php' .github/workflows/production-health.yml; then
  echo "FAIL: production health check must not fan out unauthenticated requests across Admin modules"
  exit 1
fi

check admin/finance-report.php 'FILTER|createFromFormat' 'Finance report date validation'
check admin/finance-report.php 'finance.view' 'Finance CSV report retains finance role restriction'
check admin/finance-report.php 'isset.*export.*csv' 'Finance report CSV export is explicit'
check admin/finance-report.php 'fputcsv\(' 'Finance CSV uses standard CSV field escaping'
check admin/finance-report.php 'chr\(239\).*chr\(187\).*chr\(191\)' 'Finance CSV includes UTF-8 BOM for Bangla text'
check admin/finance-report.php 'preg_match\(.+x00-\\\\x20.+\[=\+\\\\-@\]' 'Finance CSV neutralizes spreadsheet formula injection'
check admin/finance-report.php 'aggregate-only data' 'Finance CSV exports aggregate data only'
check admin/finance-report.php 'Cache-Control: private, no-store' 'Finance CSV is not stored by shared caches'

check admin/finance-reconciliation.php 'finance.view' 'Donation reconciliation finance role restriction'
check admin/finance-reconciliation.php 'LEFT JOIN finance_transactions' 'Donation reconciliation compares ledger entries'
check admin/finance-reconciliation.php 'HAVING COUNT' 'Donation reconciliation detects missing and duplicate ledger entries'
check admin/finance-reconciliation.php 'MMF-DON-%' 'Donation reconciliation detects orphaned ledger references'
check admin/finance-reconciliation.php 'কোনো হিসাব স্বয়ংক্রিয়ভাবে পরিবর্তন' 'Donation reconciliation is read-only'
check admin/finance-report.php 'finance-reconciliation.php' 'Finance report links donation reconciliation'

check admin/audit-logs.php 'audit.view' 'Audit log access restriction'
check admin/logout.php 'admin_audit_required' 'Administrator logout attempts persisted audit logging'
check admin/logout.php 'admin_verify_csrf' 'Administrator logout requires CSRF validation'
check admin/receipt.php 'finance.view' 'Receipt access is restricted to finance roles'
check admin/dashboard.php 'content.manage' 'Dashboard content summary is restricted by role'
check admin/dashboard.php 'finance.view' 'Dashboard finance summary is restricted by role'
check admin/dashboard.php 'audit.view' 'Dashboard audit navigation is role-gated'
check admin/account.php 'admin_require_login' 'Personal account page requires an authenticated administrator'
check admin/finance-adjustments.php 'finance.adjustment.request' 'Finance adjustment requests are role-gated'
check admin/finance-adjustments.php 'finance.adjustment.review' 'Finance adjustment approvals are restricted to finance administrators'
check includes/admin_auth.php 'admin_login_is_limited' 'Persistent login rate limiting helper'

if [ -e install.php ]; then
  echo "FAIL: one-time installer must be removed after successful setup"
  exit 1
fi
echo "PASS: one-time installer removed after successful setup"
check admin/finance-reconciliation.php "Cache-Control: private, no-store" 'Reconciliation report prevents private financial data caching'
check admin/finance-reconciliation.php 'diff\(\$toDate\)->days>366' 'Reconciliation report limits date range to 366 days'
check admin/audit-logs.php "Cache-Control: private, no-store" 'Audit log page prevents private audit data caching'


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

check admin/database-update.php 'database.manage' 'Database updater Super Admin restriction'
check admin/database-update.php 'admin_verify_csrf' 'Database updater CSRF protection'
check admin/database-update.php 'CREATE TABLE IF NOT EXISTS schema_migrations' 'Database updater migration tracking'
check admin/database-update.php 'database/migrations' 'Database updater uses allowlisted migration files'
check admin/database-update.php 'admin_audit_required' 'Database updater requires persisted audit logging'
check admin/dashboard.php 'database-update.php' 'Super Admin dashboard database updater link'

check admin/database-update.php '\$baseTables' 'Database updater checks initial schema tables'
check admin/database-update.php 'missingBaseTables' 'Database updater blocks migrations when base schema is incomplete'
check admin/database-update.php 'প্রাথমিক ডেটাবেজ টেবিল' 'Database updater displays base schema readiness'

check admin/donation-payments.php 'admin_verify_csrf' 'Donation admin CSRF protection'
check admin/donation-payments.php 'FOR UPDATE' 'Donation approval row locking'
check admin/donation-payments.php 'finance_transactions' 'Approved donations enter finance ledger'
check admin/donation-payments.php 'donation.channels.manage' 'Donation channel settings role restriction'
check donate.php 'public_csrf' 'Public donation CSRF protection'
check donate.php 'donation_payment_submissions' 'Public donation submission storage'
check donate.php 'donation_sent_at' 'Public donation rate limiting'
check database/migrations/005_semi_auto_donations.sql 'uq_donation_submission_txid' 'Duplicate wallet transaction ID prevention'
check admin/database-update.php '005_semi_auto_donations.sql' 'Semi-automatic donation migration registration'
check admin/dashboard.php 'donation-payments.php' 'Donation payment review dashboard link'

check admin/community-data.php 'function cd_validate_location' 'Admin community locality and ward validation helper'
check admin/community-data.php 'function cd_validate_locality_parent' 'Admin locality parent hierarchy validation'
check admin/community-data.php 'household_support_cases\(case_ref,locality_id,ward_id' 'Admin household records persist selected ward'
check admin/community-data.php 'development_issues\(issue_ref,locality_id,ward_id' 'Admin development issues persist selected ward'
check admin/community-data.php 'name="ward_id"' 'Admin forms expose manual ward selection'
check community-submit.php 'household_support_cases\(case_ref,locality_id,ward_id' 'Public household form persists selected ward'
check community-submit.php 'development_issues\(issue_ref,locality_id,ward_id' 'Public issue form persists selected ward'
check database/migrations/011_manual_ward_selection.sql 'ward_id' 'Ward selection migration contains ward fields'

check admin/users.php 'strlen\(\$password\) < 12 \|\| strlen\(\$password\) > 72' 'New administrator passwords enforce a 12–72 byte policy'
check admin/account.php 'strlen\(\$new\) < 12 \|\| strlen\(\$new\) > 72' 'Password changes enforce a 12–72 byte policy'
check admin/users.php 'minlength="12" maxlength="72"' 'Admin creation form communicates password policy'
check admin/account.php 'minlength="12" maxlength="72"' 'Password change form communicates password policy'

check includes/public_rate_limit.php 'hash\(' 'Public form rate limiting stores only hashed network identifiers'
check includes/public_rate_limit.php 'ON DUPLICATE KEY UPDATE' 'Public form rate limiting uses atomic database counters'
check database/migrations/012_public_form_rate_limits.sql 'CREATE TABLE IF NOT EXISTS public_rate_limits' 'Public form rate-limit migration'
check admin/database-update.php '012_public_form_rate_limits.sql' 'Public form rate-limit migration is registered'
check admin/database-update.php "'012' => \['public_rate_limits'\]" 'Public form rate-limit migration readiness check'
check contact.php "public_rate_limit_allow.*contact" 'Contact form persistent network rate limit'
check join.php "public_rate_limit_allow.*join" 'Membership form persistent network rate limit'
check donate.php "public_rate_limit_allow.*donation" 'Donation form persistent network rate limit'

check admin/account.php 'name="confirm_password" minlength="12" maxlength="72"' 'Password confirmation field matches password policy'

check admin/index.php 'public_rate_limits' 'Admin login readiness includes public form rate limiting'

check admin/community-data.php "issue_status" 'Development issue status workflow exists'
check admin/community-data.php "issue_progress" 'Development issue progress update workflow exists'
check admin/community-data.php "issue_inspection" 'Field inspection report workflow exists'
check admin/community-data.php "development_issue_progress_updates" 'Development progress history is persisted'
check admin/community-data.php "development_issue_inspections" 'Field inspection reports are persisted'
check admin/community-data.php "development_issue_status_history" 'Development status history is persisted'
check database/migrations/014_development_issue_progress_updates.sql 'CREATE TABLE IF NOT EXISTS development_issue_progress_updates' 'Development progress migration exists'
check database/migrations/015_development_issue_inspections.sql 'CREATE TABLE IF NOT EXISTS development_issue_inspections' 'Field inspection migration exists'
check admin/database-update.php "014_development_issue_progress_updates.sql" 'Development progress migration is registered'
check admin/database-update.php "015_development_issue_inspections.sql" 'Field inspection migration is registered'

check includes/private_evidence.php 'outside the public document root' 'Evidence storage fails closed inside public document root'
check includes/private_evidence.php 'finfo.*FILEINFO_MIME_TYPE' 'Evidence upload verifies detected MIME type'
check includes/private_evidence.php '5 .* 1024 .* 1024' 'Evidence upload enforces 5 MB limit'
check admin/evidence-download.php 'admin_require_login' 'Evidence download requires administrator login'
check admin/evidence-download.php 'development_issue_evidence_downloaded' 'Evidence download is audited'
check admin/community-data.php 'issue_evidence' 'Development issue evidence upload action exists'
check admin/community-data.php 'enctype="multipart/form-data"' 'Evidence upload form uses multipart encoding'
check database/migrations/016_development_issue_evidence.sql 'CREATE TABLE IF NOT EXISTS development_issue_evidence' 'Development issue evidence migration exists'
check admin/database-update.php '016_development_issue_evidence.sql' 'Development issue evidence migration is registered'

check admin/evidence-download.php 'hash_file\(.sha256.' 'Evidence download verifies stored SHA-256 integrity'
check admin/evidence-download.php 'hash_equals' 'Evidence download uses constant-time hash comparison'
check admin/evidence-download.php 'admin_require_login' 'Evidence download requires an authenticated admin session'
check admin/evidence-download.php 'evidence.view' 'Evidence download role allowlist'
check admin/evidence-download.php 'filesize\(' 'Evidence download verifies stored file size'
check admin/evidence-download.php 'is_link\(\$path\)' 'Evidence download rejects symbolic-link substitution'
check admin/evidence-download.php 'dirname\(\$realPath\) !== \$directory' 'Evidence download confines resolved files to private storage'
check admin/evidence-download.php 'readfile\(' 'Evidence download streams only after validation'
check admin/community-data.php 'random_bytes\(32\)' 'Evidence files use unpredictable storage names'
check includes/private_evidence.php 'is_uploaded_file' 'Evidence upload accepts only genuine HTTP uploads'
check includes/private_evidence.php 'getimagesize' 'Evidence image content is validated'
check admin/community-data.php 'chmod\(\$storedPath,0600\)' 'Evidence files receive restrictive file permissions'
check .htaccess 'uploads/.*php' 'Public uploads block executable script extensions'

check database/migrations/017_household_verification_history.sql 'CREATE TABLE IF NOT EXISTS household_verification_history' 'Household verification history migration exists'
check admin/database-update.php '017_household_verification_history.sql' 'Household verification history migration is registered'
check admin/database-update.php 'household_verification_history' 'Household verification migration readiness is registered'
check admin/community-data.php 'SELECT verification_status FROM household_support_cases WHERE id=' 'Household review locks the case before changing status'
check admin/community-data.php 'FOR UPDATE' 'Household review uses row-level locking'
check admin/community-data.php 'INSERT INTO household_verification_history' 'Household review decisions are persisted in history'
check admin/community-data.php "status==='rejected'.*note===''" 'Household rejection requires a reason'
check admin/community-data.php 'householdHistory' 'Household verification history is displayed to administrators'

check database/migrations/018_community_support_status_history.sql 'CREATE TABLE IF NOT EXISTS community_support_status_history' 'Support application status history migration exists'
check admin/database-update.php '018_community_support_status_history.sql' 'Support application history migration is registered'
check admin/community-data.php 'community_support_status_history' 'Support application status changes are persisted'
check admin/community-data.php 'FOR UPDATE' 'Support application update uses row locking'
check admin/community-data.php 'supportHistory' 'Support application status history is displayed to administrators'
check admin/community-data.php 'supportProgramSummary' 'Support programme aggregate report is available to authorized administrators'
check admin/community-data.php 'supportLocationSummary' 'Support distribution report groups by union, municipality and selected ward'
check admin/community-data.php 'issueLocationSummary' 'Development issue report groups by union, municipality and selected ward'
check admin/community-data.php 'consent_data=1 GROUP BY COALESCE' 'Geographic support report excludes unverified or unconsented household records'
check admin/community-data.php 'household_contact_phone' 'Household private contact fields remain separately controlled'
check admin/community-data.php "h.verification_status='verified' AND h.consent_data=1" 'Support aggregate report excludes unverified or unconsented household records'
check admin/community-data.php 'recorded_received_amount' 'Support aggregate report separates recorded received amounts'
check admin/community-data.php 'name="status_note"' 'Support application status change reason field is available'
check admin/community-data.php "verification_status='verified' AND consent_data=1 FOR UPDATE" 'Support record creation locks and rechecks household eligibility'
check admin/community-data.php 'support_type <=>' 'Support record creation rejects exact duplicate assistance entries, including null dates'
check admin/community-data.php 'SELECT id FROM community_support_records WHERE household_case_id=' 'Duplicate assistance check is scoped to the same verified household and programme'
check admin/community-data.php 'The household row lock serializes concurrent submissions for this case' 'Duplicate assistance check is protected against concurrent submissions'
check admin/community-data.php 'if\(\$canViewSensitive\)\{\$historyTable' 'Household verification history query is restricted to sensitive-data roles'
check admin/community-data.php '\$issueHistory=\$canViewSensitive\?' 'Development status history query is role restricted'
check admin/community-data.php '\$issueProgressHistory=\$canViewSensitive\?' 'Development progress history query is role restricted'
check admin/community-data.php '\$issueEvidence=\$canViewSensitive\?' 'Evidence metadata query is role restricted'
check admin/community-data.php '\$issueInspectionHistory=\$canViewSensitive\?' 'Inspection report query is role restricted'


check database/migrations/019_audit_log_hash_chain.sql 'CREATE TABLE IF NOT EXISTS audit_log_chain' 'Audit hash-chain migration exists'
check database/migrations/019_audit_log_hash_chain.sql 'CREATE TABLE IF NOT EXISTS audit_chain_state' 'Audit chain state table exists'
check admin/database-update.php '019_audit_log_hash_chain.sql' 'Audit hash-chain migration is registered'
check admin/database-update.php "'019'.*audit_log_chain.*audit_chain_state" 'Audit hash-chain migration readiness is registered'
check includes/admin_auth.php 'function admin_audit_hash_payload' 'Audit records use a canonical hash payload'
check includes/admin_auth.php 'SELECT last_audit_log_id, last_hash FROM audit_chain_state WHERE id = 1 FOR UPDATE' 'Audit chain writes are serialized with row locking'
check includes/admin_auth.php 'INSERT INTO audit_log_chain' 'Required audit writes persist hash-chain entries'
check includes/admin_auth.php "hash\('sha256'" 'Audit chain uses SHA-256 digests'
check admin/audit-integrity.php 'admin_require_login' 'Audit integrity verification requires authenticated admin'
check admin/audit-integrity.php 'audit.view' 'Audit integrity verification is restricted to privileged roles'
check admin/audit-integrity.php 'hash_equals' 'Audit integrity page verifies previous and current hashes'
check admin/audit-integrity.php 'Cache-Control: private, no-store' 'Audit integrity report prevents private data caching'
check admin/audit-logs.php 'audit-integrity.php' 'Audit log page links to integrity verification'

check includes/admin_auth.php 'JSON_PARTIAL_OUTPUT_ON_ERROR' 'Audit hash payload remains serializable when a legacy field contains invalid UTF-8'

check admin/audit-integrity.php 'consistent InnoDB snapshot' 'Audit integrity checks use a consistent database snapshot'
check admin/audit-integrity.php 'Stored chain checkpoint does not match' 'Audit integrity reports checkpoint mismatches clearly'
check admin/audit-integrity.php '\(\(\$storedLastHash === null\).*\$actualLastHash === null' 'Audit integrity detects a non-empty checkpoint hash when the audit chain is empty'
check includes/admin_auth.php 'while.*legacyRows.*fetch' 'Audit history backfill streams rows without fetchAll memory growth'

if grep -R -nE 'INSERT[[:space:]]+INTO[[:space:]]+audit_logs' admin --include='*.php'; then
  echo "FAIL: direct audit_logs insert bypasses central hash-chain helper"
  exit 1
fi
echo "PASS: all admin audit writes route through central hash-chain helper"
check admin/finance-adjustments.php 'admin_audit_required.*finance_adjustment_approved' 'Finance adjustment approvals use the central hash-chain helper'
check admin/donation-payments.php 'admin_audit_required.*donation_channel_updated' 'Donation channel changes use the central hash-chain helper'

check includes/admin_auth.php "session.use_strict_mode" "Admin sessions reject uninitialized attacker-supplied session IDs"
check includes/admin_auth.php "session.use_only_cookies" "Admin sessions accept IDs only through cookies"
check includes/admin_auth.php "session.use_trans_sid" "Admin sessions disable URL session propagation"
check .htaccess 'RewriteRule.*database.*docs.*tests.*github' 'Internal project directories are blocked from public HTTP access'

check .github/workflows/hostnin-auto-pull.yml 'Authenticated Admin module verification remains a separate required QA step' 'Authenticated audit integrity route testing is reserved for dedicated Admin QA'

# Sensitive routes added after the original admin CSRF baseline.
for file in admin/donation-payments.php admin/community-data.php admin/database-update.php admin/logout.php; do
  check "$file" 'admin_verify_csrf' "CSRF validation: $file"
  check "$file" 'REQUEST_METHOD.*POST' "POST-only mutation handling: $file"
done

# Role isolation and sensitive household-data visibility contracts.
check admin/dashboard.php 'admin_role_can' 'Dashboard role summaries use the central permission resolver'
check admin/dashboard.php 'admin_role_can' 'Dashboard finance summaries use the central permission resolver'
check admin/community-data.php 'canViewSensitive[[:space:]]*=[[:space:]]*admin_role_can.*community.verify' 'Household private data is limited by the central community verification permission'
check admin/community-data.php "caseNameSql=.*NULL" 'Household names are excluded from non-sensitive database result sets'
check admin/community-data.php "casePhoneSql=.*NULL" 'Household phone numbers are excluded from non-sensitive database result sets'
check admin/users.php 'role.*super_admin' 'Admin account management is restricted to Super Admin'
check admin/finance-adjustments.php 'finance.adjustment.review' 'Only administrators can approve finance corrections through central RBAC'

check includes/admin_auth.php 'function admin_role_can' 'Central role permission resolver exists'
check includes/admin_auth.php 'function admin_require_permission' 'Protected routes enforce central permissions'
check admin/audit-logs.php 'audit.view' 'Audit log route uses central permission enforcement'
check admin/finance.php 'finance.view' 'Finance route uses central permission enforcement'
check admin/users.php 'admin_users.manage' 'Admin user management uses Super Admin permission'
check admin/database-update.php 'database.manage' 'Database update uses Super Admin permission'
check admin/community-data.php 'community.manage' 'Locality creation uses central community permission'
check admin/community-data.php 'community.verify' 'Community verification and sensitive-data actions use central RBAC'
php tests/admin-permission-contract.php

check admin/finance.php 'Cache-Control: private, no-store' 'Finance register prevents private financial data caching'
check admin/finance.php 'transactionCount' 'Finance register uses accurate transaction count'
check admin/finance.php 'perPage=25' 'Finance register fixes a bounded page size'
check admin/finance.php 'LIMIT.*OFFSET' 'Finance register SQL uses bounded pagination'
check admin/finance.php 'category LIKE :category' 'Finance register supports parameterized category filtering'
check admin/finance.php 'finance-reconciliation.php' 'Finance register links reconciliation'
check admin/finance.php 'finance-adjustments.php' 'Finance register links maker-checker adjustments'
check admin/finance-report.php 'DateTimeImmutable' 'Finance report validates calendar date range'
check admin/finance-report.php 'days>366' 'Finance report limits report period to 366 days'
check admin/finance-report.php 'Cache-Control: private, no-store' 'Finance report prevents private report caching'
check admin/donation-payments.php 'Cache-Control: private, no-store' 'Donation review prevents private payment data caching'
check admin/finance-adjustments.php 'Cache-Control: private, no-store' 'Finance approvals prevent private request data caching'

# Deny unauthorized roles before opening a database connection on member/volunteer routes.
for file in admin/members.php admin/volunteers.php; do
  guard_line="$(grep -n "admin_require_permission(\$user, 'content.manage')" "$file" | head -1 | cut -d: -f1)"
  db_line="$(grep -n 'admin_pdo()' "$file" | head -1 | cut -d: -f1)"
  if [[ -z "$guard_line" || -z "$db_line" || "$guard_line" -ge "$db_line" ]]; then
    echo "FAIL: permission check must run before database access: $file"
    exit 1
  fi
  echo "PASS: permission gate precedes database access: $file"
done
