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

# Re-running migration 010 must preserve operator-entered provenance and review state.
grep -Fq "WHEN l.source_title IS NULL OR TRIM(l.source_title) = ''" "$migration" || {
  echo "FAIL: source_title backfill can overwrite an existing value"
  exit 1
}
grep -Fq "WHEN l.source_url IS NULL OR TRIM(l.source_url) = ''" "$migration" || {
  echo "FAIL: source_url backfill can overwrite an existing value"
  exit 1
}
grep -Fq "ELSE l.relationship_status" "$migration" || {
  echo "FAIL: relationship status backfill does not preserve existing decisions"
  exit 1
}
if grep -Eq "source_checked_on[[:space:]]*=[[:space:]]*NULL" "$migration"; then
  echo "FAIL: migration 010 clears source_checked_on"
  exit 1
fi
if grep -Eq "WHEN l\.locality_type='village' AND p\.locality_type='ward' THEN 'verified'" "$migration"; then
  echo "FAIL: parent ward link must not automatically mark a village relationship verified"
  exit 1
fi

echo "PASS: migration 010 preserves curated provenance and does not infer verified village-to-ward relationships"

if grep -Fq "'SELECT 1'" "$migration"; then
  echo "FAIL: migration 010 replay branch returns an unconsumed result set"
  exit 1
fi
grep -Fq "'SET @migration_010_noop = 1'" "$migration" || {
  echo "FAIL: migration 010 replay branch must use a no-result no-op statement"
  exit 1
}
