#!/usr/bin/env bash
set -euo pipefail
page="admin/database-preflight.php"
test -s "$page"
grep -Fq "admin_require_permission(\$user, 'database.manage')" "$page"
grep -Fq "PDO::ATTR_DRIVER_NAME" "$page"
grep -Fq "information_schema.tables" "$page"
grep -Fq "information_schema.columns" "$page"
grep -Fq "information_schema.statistics" "$page"
grep -Fq "schema_migrations" "$page"
grep -Fq "locality_import_batches" "$page"
grep -Fq "locality_import_candidates" "$page"
grep -Fq "Migration 031 BBS/BGISP geocode schema" "$page"
grep -Fq "source_code_system" "$page"
grep -Fq "metropolitan_thana" "$page"
grep -Fq "backup_restore_tests" "$page"
grep -Fq "কেবল-পঠনযোগ্য" "$page"
grep -Fq "archive checksum" "$page"
grep -Fq "admin_render_header(\$user, 'Database Preflight', 'database-preflight')" "$page"
! grep -Eiq '(^|[[:space:]])(INSERT[[:space:]]+INTO|UPDATE[[:space:]]+[a-z_]|DELETE[[:space:]]+FROM|ALTER[[:space:]]+TABLE|CREATE[[:space:]]+TABLE|DROP[[:space:]]+TABLE|TRUNCATE[[:space:]]+TABLE)' "$page"
! grep -Fq "\$_SERVER['REQUEST_METHOD']" "$page"
grep -Fq "['Database Preflight', 'database-preflight.php', 'database.manage', 'database-preflight']" includes/admin_layout.php
grep -Fq "admin/database-preflight.php" tests/admin-layout-contract.sh
echo "PASS: read-only Production Database preflight permission, schema checks and write-safety contracts"
