#!/usr/bin/env bash
set -euo pipefail
page="admin/organization.php"
migration="database/migrations/022_organization_structure.sql"
css="assets/css/admin-organization.css"
grep -Fq "admin_require_permission(\$user, 'content.manage')" "$page"
permission_line="$(grep -n "admin_require_permission(\$user, 'content.manage')" "$page" | head -1 | cut -d: -f1)"
db_line="$(grep -n 'admin_pdo()' "$page" | head -1 | cut -d: -f1)"
[[ "$permission_line" -lt "$db_line" ]]
grep -Fq 'admin_verify_csrf()' "$page"
grep -Fq '$pdo->beginTransaction()' "$page"
grep -Fq '$pdo->rollBack()' "$page"
for action in department_created department_updated department_deleted committee_member_created committee_member_updated committee_member_deleted; do
  grep -Fq "'$action'" "$page" || { echo "FAIL: missing organization audit action: $action"; exit 1; }
done
grep -Fq 'ON DELETE SET NULL' "$migration"
grep -Fq 'CREATE TABLE IF NOT EXISTS departments' "$migration"
grep -Fq 'CREATE TABLE IF NOT EXISTS committee_members' "$migration"
grep -Fq '$orgSchemaReady' "$page"
grep -Fq 'Migration 022' "$page"
grep -Fq '@media(max-width:900px)' "$css"
grep -Fq '@media(max-width:620px)' "$css"
echo "PASS: organization CRUD security, audit, safe migration and responsive UI contracts"
