#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
db="$root/includes/db.php"
bootstrap="$root/includes/preview_schema_bootstrap.php"
health="$root/health.php"
preview_doc="$root/RENDER_PREVIEW.md"

fail() {
  echo "FAIL: $1" >&2
  exit 1
}

# Preview mode must be explicit and must not load the private Production config.
grep -Fq "getenv('MADOKMUKTO_PREVIEW_MODE') !== '1'" "$db" || fail "Preview mode is not explicitly gated"
grep -Fq "getenv('MADOKMUKTO_PREVIEW_MODE') === '1'" "$db" || fail "Preview bootstrap is not restricted to explicit Preview mode"
grep -Fq "'MADOKMUKTO_PREVIEW_DB_HOST'" "$db" || fail "Preview DB host environment variable is missing"
grep -Fq "'MADOKMUKTO_PREVIEW_DB_NAME'" "$db" || fail "Preview DB name environment variable is missing"
grep -Fq "'MADOKMUKTO_PREVIEW_DB_USER'" "$db" || fail "Preview DB user environment variable is missing"
grep -Fq "'MADOKMUKTO_PREVIEW_DB_PASSWORD'" "$db" || fail "Preview DB password environment variable is missing"
grep -Fq "'MADOKMUKTO_PREVIEW_DB_CHARSET'" "$db" || fail "Preview DB charset environment variable is missing"
grep -Fq "'MADOKMUKTO_PREVIEW_DB_PORT'" "$db" || fail "Optional Preview DB port is not supported"
grep -Fq "FILTER_VALIDATE_INT" "$db" || fail "Custom DB port is not validated"

# DDL bootstrap is pinned to the known isolated Preview database identity.
grep -Fq "getenv('MADOKMUKTO_PREVIEW_MODE') !== '1'" "$bootstrap" || fail "Schema bootstrap lacks Preview mode guard"
grep -Fq "'mysql.gb.stackcp.com'" "$bootstrap" || fail "Schema bootstrap host allowlist is missing"
grep -Fq "'Preview-3939667f'" "$bootstrap" || fail "Schema bootstrap database allowlist is missing"
grep -Fq "\$previewPort !== '46419'" "$bootstrap" || fail "Schema bootstrap TCP port allowlist is missing"
grep -Fq "updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP" "$bootstrap" || fail "Preview login-limit schema differs from base schema"
grep -Fq "idx_admin_login_lock (locked_until)" "$bootstrap" || fail "Preview login-limit index differs from base schema"

# Fresh Preview setup must explicitly require core schema and ordered migrations;
# the narrow bootstrap alone must never be represented as full app readiness.
grep -Fq "MADOKMUKTO_PREVIEW_MODE=1" "$preview_doc" || fail "Preview mode setup instruction is missing"
grep -Fq 'database/schema.sql' "$preview_doc" || fail "Core schema import step is undocumented"
grep -Fq 'database/migrations/' "$preview_doc" || fail "Migration application step is undocumented"
grep -Fq "Do not treat the Preview service as application-ready until these steps are complete." "$preview_doc" || fail "Application readiness gate is missing"
grep -Fq "A healthy endpoint does not certify database connectivity" "$preview_doc" || fail "Health/readiness distinction is undocumented"

# Liveness must not create a false claim about database readiness.
grep -Fq "http_response_code(200)" "$health" || fail "Health endpoint does not return HTTP 200"
grep -Fq "does not connect to or expose database state" "$health" || fail "Health endpoint database boundary is undocumented"
if grep -Eq 'new PDO|require.*db\.php|admin_pdo\(' "$health"; then
  fail "Health endpoint unexpectedly accesses the database"
fi

echo "PASS: Render Preview isolation, narrow bootstrap, explicit core-schema readiness gate and DB-independent health contracts"
