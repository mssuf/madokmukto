#!/usr/bin/env bash
set -euo pipefail
migration="database/migrations/025_site_menu_management.sql"
grep -Fq 'CREATE TABLE IF NOT EXISTS site_menu_items' "$migration"
grep -Fq 'uq_site_menu_location_href' "$migration"
grep -Fq 'idx_site_menu_visible_order' "$migration"
grep -Fq 'menu_location ENUM('\''header'\'','\''footer'\'')' "$migration"
seed_count="$(grep -c '^INSERT INTO site_menu_items' "$migration")"
guard_count="$(grep -c '^WHERE NOT EXISTS' "$migration")"
[[ "$seed_count" -eq 18 ]] || { echo "FAIL: expected 18 legacy menu seed statements, found $seed_count"; exit 1; }
[[ "$guard_count" -eq 18 ]] || { echo "FAIL: expected 18 idempotent seed guards, found $guard_count"; exit 1; }
if grep -Eiq '(^|[[:space:]])(DROP|TRUNCATE|DELETE)[[:space:]]' "$migration"; then
  echo "FAIL: migration contains destructive table/data operations"
  exit 1
fi
echo "PASS: Migration 025 is create-if-missing, non-destructive and re-runnable across all 18 preserved menu seeds"
