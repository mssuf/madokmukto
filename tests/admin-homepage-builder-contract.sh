#!/usr/bin/env bash
set -euo pipefail
page="admin/homepage-builder.php"
helper="includes/homepage_builder.php"
migration="database/migrations/026_homepage_builder.sql"
grep -Fq "homepage.content.manage" "includes/admin_auth.php"
grep -Fq "homepage.content.approve" "includes/admin_auth.php"
grep -Fq "homepage.content.publish" "includes/admin_auth.php"
grep -Fq "admin_require_login()" "$page"
grep -Fq "admin_require_permission(\$user, 'homepage.content.manage')" "$page"
grep -Fq "কমপক্ষে একটি Homepage section দৃশ্যমান রাখতে হবে" "$page"
grep -Fq "admin_verify_csrf()" "$page"
grep -Fq "admin_audit_required" "$page"
grep -Fq "beginTransaction()" "$page"
grep -Fq "rollBack()" "$page"
grep -Fq "created_by" "$page"
grep -Fq "নিজের তৈরি Revision নিজে অনুমোদন করা যাবে না" "$page"
grep -Fq "status='approved'" "$page"
grep -Fq "status='published'" "$page"
grep -Fq "homepage_publication_history" "$page"
grep -Fq "Rollback Draft" "$page"
grep -Fq "madokmukto_homepage_validate_payload" "$helper"
grep -Fq "homepage_publication" "$helper"
grep -Fq "current published pointer" "$helper" || grep -Fq "existing hard-coded homepage" "$helper"
grep -Fq "admin-homepage-builder.css" "$page"
grep -Fq "homepage-builder.php" "includes/admin_layout.php"
grep -Fq "homepage_revisions" "admin/database-update.php"
grep -Fq "CREATE TABLE IF NOT EXISTS homepage_revisions" "$migration"
grep -Fq "CREATE TABLE IF NOT EXISTS homepage_publication" "$migration"
grep -Fq "CREATE TABLE IF NOT EXISTS homepage_publication_history" "$migration"
! grep -Eiq 'DROP[[:space:]]+TABLE|TRUNCATE[[:space:]]+TABLE|DELETE[[:space:]]+FROM' "$migration"
for section in hero impact quick-links about work news activities pages community-impact community-submit funds gallery participate faq callout contact; do
  grep -Fq "madokmukto_homepage_section_visible('$section')" index.php includes/public_sections.php || {
    echo "FAIL: public homepage section is not connected to the visibility registry: $section"
    exit 1
  }
done
echo "PASS: Homepage Builder RBAC, CSRF, immutable revision workflow, maker-checker, publish history, rollback draft, section integration and safe fallback contracts"
