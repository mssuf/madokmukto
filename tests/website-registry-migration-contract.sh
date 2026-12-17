#!/usr/bin/env bash
set -euo pipefail

migration="database/migrations/034_website_registry.sql"
actor_doc="docs/multi-tenant/PHASE1B_FOREIGN_KEY_AND_ACTOR_INVENTORY.md"
rollout_doc="docs/multi-tenant/PHASE1B_REGISTRY_ROLLOUT.md"

tables=(websites website_domains website_admin_access website_database_profiles website_deployments)
for table in "${tables[@]}"; do
  grep -Fq "CREATE TABLE IF NOT EXISTS ${table}" "$migration" || {
    echo "FAIL: missing idempotent CREATE TABLE for ${table}"
    exit 1
  }
done

if grep -Eiq '(^|[[:space:]])(ALTER|DROP|TRUNCATE|DELETE|UPDATE|INSERT)[[:space:]]' "$migration"; then
  echo "FAIL: registry migration must contain only additive CREATE TABLE statements"
  exit 1
fi

grep -Fq 'REFERENCES admin_users(id)' "$migration"
grep -Fq 'REFERENCES websites(id)' "$migration"
grep -Fq 'profile_key' "$migration"
if grep -Eiq '^[[:space:]]*(password|secret|private_key|ftp_password|database_password)[[:space:]]' "$migration"; then
  echo "FAIL: secret-like field found in registry migration"
  exit 1
fi

grep -Fq 'tenant_admin_actors' "$actor_doc"
grep -Fq 'RESTRICT' "$actor_doc"
grep -Fq 'No Production connection or query was made' "$actor_doc"
grep -Fq 'rollback' "$rollout_doc"
grep -Fiq 'never drop registry tables automatically' "$rollout_doc"
grep -Fq 'Production migration' "$rollout_doc"

echo "PASS: migration 034 is additive, re-runnable by construction, and stores no credentials"
echo "PASS: actor boundary and explicit non-destructive rollback contract are documented"
