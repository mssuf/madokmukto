# Finance Ledger Reconciliation and Posting Architecture

## Status

Architecture proposal only. This document does not authorize schema changes, historical posting, or production financial-data mutation.

## 1. Current accounting boundaries

The application currently has two distinct financial record paths:

1. **Legacy cashbook** — `donations` and `finance_transactions`. Semi-automatic donation approval writes a donation receipt and a corresponding income transaction in one database transaction. Finance adjustments preserve the original transaction and create reversal/replacement rows after independent approval.
2. **Double-entry journal** — `journal_entries`, `journal_lines`, and `chart_of_accounts`. Vouchers are created as pending, independently reviewed, and only posted entries are included in the Trial Balance.

The current `admin/finance-reconciliation.php` is a read-only donation-to-legacy-cashbook report. It detects missing, duplicate, amount/date-mismatched donation ledger rows and orphaned `MMF-DON-*` references. It does not reconcile legacy cashbook totals to posted double-entry journals.

**Do not treat a balanced Trial Balance as proof that the legacy cashbook is complete.** The two ledgers have separate scopes until an explicit, reviewed posting bridge exists.

## 2. Non-negotiable safety rules

- Preserve all existing donation, cashbook, adjustment, journal, and audit records.
- Never edit or delete posted journal lines or historical cashbook rows to force a match.
- Never auto-post historical transactions merely because a receipt/reference looks familiar.
- Keep reconciliation reports read-only. Exceptions require a human-reviewed correction workflow.
- Require independent maker-checker approval for any generated journal batch.
- Use BDT minor units (paisa) or exact DECIMAL arithmetic; do not use binary floating-point for posting decisions.
- Every generated posting must be idempotent and traceable to one immutable source record.
- Keep public donation intake separate from accounting posting permissions.

## 3. Proposed controlled posting bridge

### Phase A — Read-only baseline

For a selected closed/open accounting period, produce:
- source counts and totals for donations and legacy income/expense rows;
- one-to-one donation receipt matches;
- missing, duplicate, amount/date mismatch and orphan-reference exceptions;
- posted/pending/rejected journal totals by account and period;
- a clear statement that unmatched legacy amounts are not yet represented in the journal.

Persist no financial rows during this phase. Exported reports must avoid donor personal data unless the viewer has an explicitly approved need.

### Phase B — Explicit account mapping

Introduce a reviewed mapping configuration for each supported source category/type to valid active leaf accounts. A mapping must define the debit and credit sides and may not target group/inactive accounts. Missing or ambiguous mappings block batch creation.

No default mapping should be inferred solely from a category label. Mapping changes must be audited and versioned.

### Phase C — Draft posting batch

Create a batch with:
- period, source type, source record ID, mapping version, and creator;
- a unique idempotency key over source type + source ID + posting purpose/version;
- a reference back to the original cashbook record;
- balanced journal lines generated from the approved mapping;
- a stored source snapshot/hash so later source edits are detectable.

The unique key must be enforced by MySQL, not only application checks. Batch creation and all journal rows must be atomic. Repeated requests must return the existing batch rather than create another posting.

### Phase D — Independent review and posting

The reviewer must differ from the maker. Before posting, re-read and lock the batch and source row, verify the source snapshot, mapping version, active accounts, line count, and exact debit/credit equality. Only then transition the batch/journal to posted and write the audit event in the same transaction.

If validation or audit persistence fails, roll back the entire operation and display only a safe error. Posted entries remain immutable; corrections use separately approved reversal entries.

### Phase E — Period reconciliation

Provide separate comparisons:
- legacy cashbook vs donation receipts;
- legacy cashbook vs journal bridge postings;
- journal debit vs credit;
- source-to-journal completeness and duplicate-posting checks.

A period cannot be labelled reconciled while any blocking exception remains. Warnings and approved, documented adjustments must remain visible.

## 4. Concurrency and transaction requirements

- Lock source and batch rows with `SELECT ... FOR UPDATE` inside InnoDB transactions.
- Add unique constraints for source idempotency and batch/voucher references.
- Use conditional status updates (`WHERE status='pending'`) and require exactly one affected row.
- Keep the source lock, journal insert, status transition, and required audit write in one transaction.
- Test simultaneous approval attempts from two independent authenticated sessions; exactly one may post.
- Test audit/database failures at each write boundary; no partial donation, cashbook, journal, status, or audit-chain writes may remain.
- Retry deadlocks only with a small bounded policy and only when the operation is idempotent. Never retry validation or permission failures.

## 5. Migration and rollout gates

1. Confirm production backup and a successful restore rehearsal.
2. Apply additive, idempotent schema migrations in an isolated MySQL environment.
3. Run read-only baseline reports against a controlled copy of production data.
4. Review account mappings and exception totals with authorized finance owners.
5. Create draft batches only in a staging/test database first.
6. Verify maker-checker, idempotency, concurrency, rollback, and audit-chain behavior.
7. Release the read-only reporting UI first; keep posting disabled until all gates pass.
8. Enable posting only through an explicit feature flag after written finance-owner acceptance.
9. Never run historical backfill automatically during deployment.

## 6. Acceptance tests

- Matched, missing, duplicate, amount/date mismatch, and orphan-reference cases.
- Date-range boundaries and maximum report period.
- Read-only report cannot mutate financial records.
- Missing/disabled account mapping blocks draft generation.
- Repeated source posting returns one existing idempotent batch.
- Concurrent approvals result in exactly one posted journal.
- Maker cannot approve their own batch.
- Audit insert/chain failure rolls back every related write.
- Posted journals are immutable and corrections use reversals.
- Trial Balance includes posted entries only and remains balanced.
- Legacy cashbook totals remain separately visible until the bridge is formally accepted.

## 7. Release boundary

This architecture is not permission to migrate or post production history. Production activation requires a verified deployment, successful backup/restore evidence, role-tested approval flows, and acceptance by the organization's authorized finance owner.
