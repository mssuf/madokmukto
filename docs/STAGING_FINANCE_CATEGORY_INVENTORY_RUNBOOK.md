# Staging Finance Category Inventory — Execution Runbook

**Repository:** `mssuf/madokmukto`  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Status:** Prepared; NOT executed  
**Companion SQL:** `database/diagnostics/finance-category-inventory-readonly.sql`

## Objective

Collect the exact legacy Finance category strings and aggregate counts needed to complete the Finance mapping worksheet. This is a staging-only, read-only diagnostic. It does not create account mappings or post journals.

## Verified source contract

The current PHP Finance workflow writes to `finance_transactions` using these fields:

- `transaction_type`
- `category`
- `amount`
- `description`
- `transaction_date`
- `reference_no`
- `recorded_by`

The diagnostic reads only `transaction_type`, `category`, and `transaction_date`, plus aggregate counts. It does not read donor identity, amount, descriptions, receipt/reference values, or administrator IDs.

## Mandatory preconditions

1. Use an isolated, sanitized staging database—not production.
2. Confirm the active database/schema name independently before execution.
3. Confirm staging has no production credentials and contains synthetic or properly sanitized records.
4. Use a database account with SELECT-only privileges. The SQL also opens an explicit read-only transaction.
5. Confirm the SQL client is connected to the intended staging database; do not paste credentials into chat or commit them to the repository.
6. If the table or any required column is missing, stop. Do not improvise schema changes or run migrations as part of this diagnostic.

## Execution and evidence

1. Open the staging database in an approved SQL client.
2. Review `database/diagnostics/finance-category-inventory-readonly.sql`.
3. Execute the complete script in one session.
4. Confirm the first result lists the three expected columns.
5. Export only the two aggregate result sets (category/type/count/date range and compact totals). Do not export transaction rows.
6. Record the staging schema identifier, execution date, operator role, and query/script commit SHA in the QA evidence log. Do not record passwords or connection strings.
7. Transfer only the sanitized aggregate output into the mapping worksheet for Finance review.

## Stop conditions

Stop and report a blocker if:
- the active schema cannot be positively identified as staging;
- the account has write privileges or read-only transaction cannot start;
- required columns are absent;
- output contains unexpected personal or transaction-level details;
- the staging database is not isolated or sanitized.

## Acceptance / next gate

- [ ] Staging environment and SELECT-only account confirmed.
- [ ] Expected table/columns verified.
- [ ] Read-only transaction completed successfully.
- [ ] Category inventory and totals exported without personal data.
- [ ] Exact category strings reviewed; spelling/spacing variants retained separately.
- [ ] Finance approver and independent reviewer approve every proposed mapping.
- [ ] Unknown/unapproved categories remain excluded from automated journal posting.

**Release boundary:** No production DB access, writes, migrations, category normalization, chart-of-account edits, journal posting, deployment, or merge is authorized by this runbook. Mapping and ledger integration remain blocked until the evidence and approvals above are complete.
