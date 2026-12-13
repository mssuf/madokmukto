# RED TEAM — Finance Integrity & Transaction Safety Audit

**Project:** Madokmukto Foundation  
**Repository:** mssuf/madokmukto  
**Branch:** red-team/phase-0-dependency-matrix  
**Audit date:** 2026-12-14  
**Status:** Source audit and CI contract only; runtime MySQL behavior remains unverified.

## 1. Executive decision

The inspected Finance write paths generally group their business records and required audit event in a single PDO transaction. The payment-submission schema enforces provider-scoped transaction-ID uniqueness. The voucher workflow uses balanced debit/credit validation, row locking, pending-state checks, maker-checker separation, and posted-only Trial Balance aggregation.

**Critical accounting-scope limitation:** the legacy register (donations + finance_transactions) and the double-entry journal (journal_entries + journal_lines) are separate ledgers. Donations, manual income/expense entries, payment approvals, and legacy adjustments write to finance_transactions; they do not automatically create double-entry journal vouchers. admin/trial-balance.php aggregates only journal_lines attached to posted journal entries. Therefore the current Trial Balance is not a consolidated report of all Foundation income and expenditure.

This is an accounting integration gap, not proof that an individual transaction was lost. Do not claim the Trial Balance represents the full Foundation books until an approved opening-balance/mapping and migration strategy reconciles the legacy ledger into the double-entry system without double posting.

## 2. Source findings

### A. Legacy donation and income/expense register — admin/finance.php

- Donation creation inserts a donations row, matching income row in finance_transactions, and required audit event before commit.
- Other income/expense creation inserts the legacy ledger row and required audit event before commit.
- Both paths roll back on exceptions.
- Finance POST requires finance.journal.create; viewing finance.view alone is not enough to write.
- Amount validation currently uses FILTER_VALIDATE_FLOAT. This is a source-level precision review item; the double-entry voucher path uses integer paisa parsing instead. Do not change monetary parsing until a compatibility-safe test covers decimal edge cases and database DECIMAL behavior.

### B. Manual mobile-payment review — admin/donation-payments.php

- Migration 005 defines unique (provider, transaction_id) on donation_payment_submissions, preventing duplicate submission of the same provider transaction ID at the database layer.
- Review locks the submission row with FOR UPDATE and only accepts pending status.
- Approval creates the donation, corresponding legacy income row, submission status update, and audit event in one transaction.
- Rejection updates the submission and audit event without creating income.
- The interface correctly states that there is no merchant API/gateway integration; approval depends on human verification of funds received.

### C. Finance adjustments — admin/finance-adjustments.php

- Request creation locks the source legacy transaction and excludes donation-linked rows.
- Pending/approved duplicate requests are checked while the source transaction is locked.
- Approval locks both request and source transaction, rechecks the original snapshot, creates reversal and replacement legacy rows, updates request status, and writes audit before commit.
- Creator cannot approve or reject their own request.
- The original legacy transaction remains unchanged.
- Runtime route includes a CREATE TABLE IF NOT EXISTS schema bootstrap even though migration 004 exists. This is a deployment/schema-drift concern to review separately; no schema change is authorized by this audit.

### D. Double-entry vouchers — admin/vouchers.php

- Voucher amount parsing converts decimal values into integer paisa for balance validation.
- Requires at least two and at most forty effective lines; each line must contain exactly one positive Debit or Credit.
- Total Debit and Credit must match.
- New voucher lines must reference active non-group ledger accounts.
- Creation writes pending entry, lines, and audit in one transaction.
- Review locks the journal entry, requires pending status, rejects self-review, rechecks line count and debit/credit balance, performs a conditional state update, writes audit, and commits.
- Migration 020 defines a unique voucher number.
- Posted entries are treated as immutable in the current UI guidance; reversal is the intended correction model.

### E. Audit writer — includes/admin_auth.php

- When called inside an existing business transaction, admin_audit_required() detects that it does not own the transaction and does not independently commit it.
- The hash-chain state row is locked with FOR UPDATE; audit row, chain row, and checkpoint update are written together.
- If audit persistence fails, the exception propagates to the business handler, which can roll back the enclosing transaction.
- If chain tables are absent, required legacy audit insert is still performed through the same PDO connection and therefore joins the caller's transaction.

### F. Trial Balance scope — admin/trial-balance.php

- The query includes only journal_entries.status='posted'.
- It does not query finance_transactions or donations.
- UI disclosure now makes this scope explicit so users do not mistake the journal-only report for a consolidated Foundation financial statement.
- It is not a Balance Sheet or Cash Flow Statement.

## 3. Required next accounting architecture decision

Before consolidating the ledgers, approve and document:
1. A chart-of-accounts mapping for every legacy income/expense category and donation channel.
2. Treatment of opening balances and historical transactions.
3. Whether each new legacy register transaction should continue to be accepted or be migrated to a single journal-first write path.
4. A duplicate-posting prevention key linking source legacy transaction/donation to journal voucher.
5. How adjustments/reversals map to journal entries.
6. Cutover date, reconciliation report, sign-off, and rollback plan.

Do not create automatic journals from legacy data until mapping is reviewed and duplicate/idempotency controls are proven in isolated staging.

## 4. Source-level regression contract

Added tests/finance-integrity-contract.sh and wired it into the PHP workflow. It checks:
- Legacy donation/transaction + audit transaction boundaries.
- Provider/transaction-ID uniqueness and locked payment review.
- Adjustment source/request locks, maker-checker, reversal/replacement, and audit.
- Voucher balance, pending-state, self-review denial, and unique voucher number.
- Posted-only Trial Balance and its explicit legacy-ledger scope disclosure.
- Audit writer participation in the caller's transaction.

These are source contracts only. Passing CI does not prove InnoDB behavior, concurrency, rollback, or authenticated browser journeys.

## 5. Outstanding staging acceptance

- [ ] Run migrations 004, 005, 019, 020 on an isolated MySQL clone and verify replay/recovery.
- [ ] Concurrent duplicate provider transaction submission test.
- [ ] Concurrent payment review test; exactly one approval creates a donation and income row.
- [ ] Fault injection after donation insert, ledger insert, audit insert, and before commit; all partial writes roll back.
- [ ] Concurrent adjustment request and approval tests.
- [ ] Verify creator cannot review own voucher; second reviewer can post only a balanced pending voucher.
- [ ] Verify posted journal and legacy register remain clearly separate in reports.
- [ ] Reconcile synthetic donations, income/expenses, adjustments, and journal entries.
- [ ] Backup restore rehearsal and rollback evidence.
- [ ] Attach redacted results to Issue #7.

## 6. Preservation and release decision

- No production database, production records, permissions, or financial data changed.
- No new financial schema migration was added.
- Existing Public Homepage, Admin shell, routes, and layouts were preserved; the only UI text clarification states the actual Trial Balance scope.
- No merge or deployment performed.
- PR #8 remains Draft until all Phase 0 acceptance gates pass.
