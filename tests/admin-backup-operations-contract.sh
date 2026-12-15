#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PAGE="$ROOT/admin/backup-operations.php"
MIGRATION="$ROOT/database/migrations/028_backup_operations.sql"
AUTH="$ROOT/includes/admin_auth.php"
LAYOUT="$ROOT/includes/admin_layout.php"
DBUPDATE="$ROOT/admin/database-update.php"
[[ -f "$PAGE" && -f "$MIGRATION" ]]
grep -Fq "admin_require_login()" "$PAGE"
grep -Fq "admin_require_permission(\$user, 'backup.manage')" "$PAGE"
grep -Fq "admin_verify_csrf()" "$PAGE"
grep -Fq "admin_audit_required(" "$PAGE"
grep -Fq "backup_inventory_recorded" "$PAGE"
grep -Fq "backup_inventory_verified" "$PAGE"
grep -Fq "backup_restore_test_recorded" "$PAGE"
grep -Fq "isolated_staging" "$PAGE"
grep -Fq "SHA-256" "$PAGE"
grep -Fq "HostNin backup job চালায় না" "$PAGE"
grep -Fq "ON DELETE RESTRICT" "$MIGRATION"
grep -Fq "backup_restore_tests" "$MIGRATION"
# Restore history must display the newest test result, not lexical MAX(result).
grep -Fq "ORDER BY t.tested_at DESC, t.id DESC LIMIT 1) AS last_restore_result" "$PAGE"
grep -Fq "backup_operations" "$DBUPDATE"
grep -Fq "'028' => '028_backup_operations.sql'" "$DBUPDATE"
grep -Fq "'backup.manage' => ['super_admin']" "$AUTH"
grep -Fq "backup-operations.php" "$LAYOUT"
if grep -Eiq 'unlink\(|rmdir\(|DROP TABLE|TRUNCATE TABLE|move_uploaded_file|readfile\(|ZipArchive|exec\(|shell_exec\(|system\(' "$PAGE"; then
  echo "FAIL: Backup Operations must not execute filesystem/archive or shell actions."
  exit 1
fi
if grep -Eiq 'password|secret|database_url|config\.php.*(value|input)' "$PAGE"; then
  echo "FAIL: Backup Operations must not render or collect credentials."
  exit 1
fi
echo "PASS: Backup Operations authorization, CSRF, audit, immutable restore evidence and no-archive-execution contracts."

# Backup verification must enforce the selected backup type's coverage policy.
grep -Fq "backup_ops_has_required_coverage(\$backup)" "$PAGE"
grep -Fq "নির্বাচিত Backup type-এর প্রয়োজনীয় coverage" "$PAGE"
if grep -Fq "Verified করতে Database, application files, uploads, private evidence, server config" "$PAGE"; then echo "FAIL: Backup verification message incorrectly requires every coverage type."; exit 1; fi
grep -Fq "includes_private_evidence" "$ROOT/includes/backup_operations.php"
echo "PASS: backup verification uses backup-type-aware coverage policy"
