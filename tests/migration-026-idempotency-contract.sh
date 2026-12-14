#!/usr/bin/env bash
set -euo pipefail
file="database/migrations/026_homepage_builder.sql"
for table in homepage_revisions homepage_publication homepage_publication_history; do
  grep -Fq "CREATE TABLE IF NOT EXISTS ${table}" "$file"
done
grep -Fq "WHERE NOT EXISTS" "$file"
grep -Fq "UNIQUE KEY uq_homepage_revision_no" "$file"
! grep -Eiq 'DROP[[:space:]]+TABLE|TRUNCATE[[:space:]]+TABLE|DELETE[[:space:]]+FROM' "$file"
echo "PASS: Migration 026 uses guarded CREATE/seed statements and contains no destructive SQL"
