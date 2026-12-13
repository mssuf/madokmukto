#!/usr/bin/env bash
set -euo pipefail

migration="database/migrations/010_locality_provenance.sql"
columns=(source_title source_url relationship_status source_checked_on)

for column in "${columns[@]}"; do
  grep -Fq "column_name = '${column}'" "$migration" || {
    echo "FAIL: migration 010 does not inspect information_schema for ${column}"
    exit 1
  }
  grep -Fq "ADD COLUMN ${column}" "$migration" || {
    echo "FAIL: migration 010 does not add ${column}"
    exit 1
  }
  grep -Fq "PREPARE stmt_${column}" "$migration" || {
    echo "FAIL: migration 010 does not prepare guarded DDL for ${column}"
    exit 1
  }
  grep -Fq "EXECUTE stmt_${column}" "$migration" || {
    echo "FAIL: migration 010 does not execute guarded DDL for ${column}"
    exit 1
  }
  grep -Fq "DEALLOCATE PREPARE stmt_${column}" "$migration" || {
    echo "FAIL: migration 010 does not release prepared statement for ${column}"
    exit 1
  }
  echo "PASS: migration 010 independently guards ${column}"
done

grep -Fq 'UPDATE community_localities l' "$migration"
grep -Fq 'relationship_status' "$migration"
grep -Fq "'unverified'" "$migration"
grep -Fq "'not_applicable'" "$migration"

echo "PASS: migration 010 retains provenance backfill and explicit unverified locality relationships"
