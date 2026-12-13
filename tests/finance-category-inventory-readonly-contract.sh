#!/usr/bin/env bash
set -euo pipefail

sql="database/diagnostics/finance-category-inventory-readonly.sql"
[[ -f "$sql" ]] || { echo "Missing staging inventory SQL: $sql"; exit 1; }

# Ignore SQL line comments before checking executable statements.
active_sql="$(sed 's/--.*$//' "$sql")"

grep -Eiq '^[[:space:]]*SET[[:space:]]+TRANSACTION[[:space:]]+READ[[:space:]]+ONLY[[:space:]]*;' <<<"$active_sql" || {
  echo "Missing explicit read-only transaction setting."
  exit 1
}
grep -Eiq '^[[:space:]]*START[[:space:]]+TRANSACTION[[:space:]]+READ[[:space:]]+ONLY[[:space:]]*;' <<<"$active_sql" || {
  echo "Missing explicit read-only transaction start."
  exit 1
}
grep -Eiq 'FROM[[:space:]]+INFORMATION_SCHEMA\.COLUMNS' <<<"$active_sql" || {
  echo "Missing schema preflight query."
  exit 1
}
grep -Eiq 'FROM[[:space:]]+finance_transactions' <<<"$active_sql" || {
  echo "Missing legacy Finance inventory source."
  exit 1
}
grep -Eiq 'GROUP[[:space:]]+BY[[:space:]]+transaction_type[[:space:]]*,[[:space:]]*category' <<<"$active_sql" || {
  echo "Missing exact category aggregation."
  exit 1
}
for field in transaction_type category transaction_date; do
  grep -Eiq "COLUMN_NAME[[:space:]]*=[[:space:]]*'?${field}'?" <<<"$active_sql" || {
    echo "Missing expected schema field: $field"
    exit 1
  }
done

# This diagnostic must never mutate schema or data.
if grep -Eiq '(^|[;[:space:]])(INSERT|UPDATE|DELETE|REPLACE|MERGE|ALTER|DROP|CREATE|TRUNCATE|RENAME|CALL|GRANT|REVOKE)[[:space:]]' <<<"$active_sql"; then
  echo "Forbidden mutating or privileged SQL statement found."
  exit 1
fi

# Prevent accidental exposure of person/transaction-level fields.
if grep -Eiq 'donor_name|phone|email|address|description|reference_no|receipt_no|recorded_by|amount' <<<"$active_sql"; then
  echo "Sensitive or unnecessary transaction field referenced."
  exit 1
fi

grep -Eiq '^[[:space:]]*COMMIT[[:space:]]*;' <<<"$active_sql" || {
  echo "Missing read-only transaction completion."
  exit 1
}

echo "Staging Finance category inventory read-only safety contract passed."
