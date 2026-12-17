#!/usr/bin/env bash
set -euo pipefail
migration="database/migrations/034_founder_knowledge_hub.sql"
grep -Fq 'CREATE TABLE IF NOT EXISTS founder_sources' "$migration"
grep -Fq 'CREATE TABLE IF NOT EXISTS founder_source_items' "$migration"
grep -Fq "automatic" "$migration" && { echo "FAIL: migration must not enable automatic publication"; exit 1; } || true
grep -Fq 'uq_founder_sources_url' "$migration"
grep -Fq 'uq_founder_item_canonical_url' "$migration"
grep -Fq 'uq_founder_item_normalized_hash' "$migration"
grep -Fq 'utf8mb4' "$migration"
if grep -Eiq '^[[:space:]]*(DROP[[:space:]]+TABLE|TRUNCATE[[:space:]]+TABLE|DELETE[[:space:]]+FROM)[[:space:]]' "$migration"; then
  echo "FAIL: destructive SQL detected"; exit 1
fi
echo "PASS: Migration 034 is additive, idempotent and includes URL/hash deduplication"
