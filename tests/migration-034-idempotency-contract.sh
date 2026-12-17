#!/usr/bin/env bash
set -euo pipefail
migration="database/migrations/034_locality_thana_types.sql"
grep -Fq "information_schema.columns" "$migration"
grep -Fq "ALTER TABLE community_localities MODIFY locality_type ENUM" "$migration"
grep -Fq "'thana'" "$migration"
grep -Fq "'metropolitan_thana'" "$migration"
grep -Fq "migration_034_noop" "$migration"
echo "PASS: migration 034 guarded replay contract."
