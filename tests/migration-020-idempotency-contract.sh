#!/usr/bin/env bash
set -euo pipefail

migration="database/migrations/020_double_entry_accounting.sql"

fail() {
  echo "FAIL: $1" >&2
  exit 1
}

# This is a source-level guard only. It does not execute SQL or prove MySQL replay safety.
for table in chart_of_accounts journal_entries journal_lines; do
  grep -Fq "CREATE TABLE IF NOT EXISTS ${table} (" "$migration" \
    || fail "migration 020 must create ${table} idempotently"
  echo "PASS: ${table} uses CREATE TABLE IF NOT EXISTS"
done

# Seed inserts must not overwrite existing account rows on replay.
grep -Fq "INSERT IGNORE INTO chart_of_accounts" "$migration" \
  || fail "chart-of-accounts seed statements must use INSERT IGNORE"
if grep -Eiq '^[[:space:]]*(UPDATE|DELETE[[:space:]]+FROM|REPLACE[[:space:]]+INTO|TRUNCATE|DROP[[:space:]]+TABLE|ALTER[[:space:]]+TABLE)[[:space:]]' "$migration"; then
  fail "unexpected destructive or mutating statement found in migration 020"
fi

# Preserve unique identities and parent/child integrity required by repeatable seeds.
grep -Fq 'UNIQUE KEY uq_chart_account_code (account_code)' "$migration" \
  || fail "account_code unique key is required"
grep -Fq 'UNIQUE KEY uq_journal_voucher_no (voucher_no)' "$migration" \
  || fail "voucher_no unique key is required"
grep -Fq 'UNIQUE KEY uq_journal_line_order (journal_entry_id,line_no)' "$migration" \
  || fail "journal line order unique key is required"
grep -Fq 'REFERENCES chart_of_accounts(id) ON DELETE RESTRICT' "$migration" \
  || fail "journal line account reference must restrict deletion"
grep -Fq 'REFERENCES journal_entries(id) ON DELETE RESTRICT' "$migration" \
  || fail "journal line entry reference must restrict deletion"

# Verify the complete seeded account-code inventory without connecting to a database.
codes=(1000 2000 3000 4000 5000 1100 1200 1300 2100 3100 4100 4200 5100 5200)
for code in "${codes[@]}"; do
  if ! grep -Fq "('${code}'" "$migration" && ! grep -Fq "SELECT '${code}'" "$migration"; then
    fail "missing seeded account code ${code}"
  fi
done

# The migration must not write into or transform the legacy operational ledger.
if grep -Eiq '^[[:space:]]*(INSERT|UPDATE|DELETE|REPLACE)[[:space:]]+.*finance_transactions' "$migration"; then
  fail "migration 020 must not mutate legacy finance_transactions"
fi

echo "PASS: migration 020 source-level idempotency, seed, uniqueness, and legacy-ledger preservation contracts"
echo "NOTE: MySQL replay, foreign-key creation, and data preservation still require isolated staging execution."
