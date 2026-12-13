# RED TEAM — Finance Ledger Integration & Reconciliation Architecture

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Status:** Architecture decision / source-audit deliverable; not an implementation authorization  
**Audit basis:** Existing PHP + MySQL source, migration 020, Finance modules and current Phase 0 contracts  
**Decision sequence:** Preserve → Audit → Plan → Implement → Test → Verify → Deploy

## 1. Executive decision

The platform currently has two distinct accounting paths:

1. **Legacy operational register:** `donations` and `finance_transactions`, used by donation receipts, income/expense entry, payment-submission approval and legacy adjustment workflows.
2. **Double-entry journal:** `chart_of_accounts`, `journal_entries`, and `journal_lines`, used by vouchers and the posted-only Trial Balance.

These are not yet a consolidated ledger. The Trial Balance reports posted journal entries only. A legacy donation, income or expense must not be assumed to exist in the journal.

**Do not enable automatic journal creation, bulk backfill, account mapping, opening-balance posting, or schema changes as part of this architecture-only step.** No production records or schema are changed by this document.

## 2. Source facts verified

- `finance.php` records donations in `donations` and also creates a legacy `finance_transactions` income row with category `অনুদান` and the receipt number as its reference.
- Other legacy income/expense entries accept a free-text category. There is no enforced category dictionary or account mapping in this flow.
- Donation payment submissions use a manual review process. The code path is not evidence of a live payment gateway or verified settlement into a particular cash/bank/MFS account.
- Legacy adjustment approval preserves the original transaction and writes a reversal plus replacement legacy rows. Donation/receipt-linked rows are excluded from that adjustment workflow.
- Migration 020 seeds broad ledger accounts: 4100 Donation Income, 4200 Other Income, 5100 Program Expenses, 5200 Administrative Expenses, plus generic cash, bank, mobile financial services, payable and accumulated-fund accounts.
- `admin/accounts.php` supports account creation and grouping; it does not provide an audited legacy-category mapping workflow.
- `journal_entries` and `journal_lines` do not currently contain a source-ledger type/id uniqueness key linking each journal to a legacy source record.
- Existing voucher code validates debit/credit balance and uses maker-checker review. The Trial Balance aggregates posted journal entries only.

## 3. Category-to-account mapping decision

**No operational category is approved for automatic mapping yet.**

The seeded chart accounts are candidates, not proof that the Foundation's actual accounting policy, custody arrangements or expense classification have been approved. In particular, do not infer that a payment method label proves which asset account received or still holds the money.

Before mapping any category, the Foundation's authorized finance approver must provide and sign off:

- the canonical list of legacy income/expense categories and their intended meanings;
- the exact ledger account code for each category;
- whether the entry is income, expense, asset, liability, equity, transfer, advance or settlement;
- the receiving/paying asset account and evidence standard;
- treatment for ambiguous, renamed, duplicate, inactive or historical categories;
- effective date and approver identity.

Unknown or unmapped categories must be held for manual review. They must never silently fall back to 4100, 4200, 5100, 5200, cash, bank or MFS accounts.

### Mapping register template (approval required)

| Legacy source | Observed value / field | Proposed target | Current decision |
|---|---|---|---|
| Donation | fixed category `অনুদান` | Not approved; 4100 is only a candidate income account | Needs finance approval and receipt/payment settlement policy |
| Other income | free-text `category` | None | Per-category mapping required |
| Expense | free-text `category` | None | Per-category mapping required |
| Donation payment submission | provider + transaction ID; manual review | No asset account inferred | Confirm settlement and receiving account |
| Adjustment reversal | generated legacy reversal row | Must reverse the exact original journal lines if journalized | Design and test before activation |
| Adjustment replacement | proposed legacy row | Must map using approved replacement category | Design and test before activation |

## 4. Recommended integration pattern

### Stage A — preserve current authority

Until a formally approved cutover, the legacy register remains the operational source for its existing workflows and the journal remains the source for posted double-entry reports. Label reports clearly; never add their totals together.

### Stage B — isolated synthetic pilot

After category mapping and accounting policy are signed off, implement a controlled integration in a non-production MySQL staging database using synthetic records only.

The eventual posting boundary should be one database transaction that:
1. locks/validates the source event;
2. resolves an approved, effective-dated category mapping;
3. validates the selected active posting accounts and accounting period;
4. creates a balanced journal entry and its lines;
5. stores an immutable source reference on the journal;
6. records an audit event in the same transaction;
7. commits only if every step succeeds.

If any step fails, roll back the entire unit. Do not create a legacy record without its required journal, or a journal without its source record, once the integrated mode is formally enabled.

### Stage C — controlled cutover

Only after the pilot reconciles and receives written sign-off should the team decide whether to:
- keep a transactional legacy-to-journal bridge, or
- move to journal-first writes with a compatibility/read model for existing legacy pages.

Do not run two independently editable accounting sources indefinitely. Select one authoritative write path at cutover and define how older reports continue to work.

## 5. Idempotency and duplicate prevention requirements

The future design must use a database-enforced unique source identity, not only a PHP pre-check.

Required logical identity:

- source system/table (for example donation, legacy transaction, payment approval, adjustment reversal, adjustment replacement);
- immutable source record ID;
- journal purpose/event type where one source can legitimately produce more than one accounting event.

A retry of the same source event must return or identify the existing journal; it must not create another posted journal. A unique constraint must protect concurrent requests. The source link must be immutable after posting. Any repair must use a reviewed reversal/correction flow, not delete-and-recreate.

The exact physical schema and uniqueness key are a later implementation decision after the source-event inventory is complete.

## 6. Historical opening balances and backfill

No historical bulk posting is authorized yet.

Before any opening balance is prepared:
- choose and approve a cutover date;
- freeze or snapshot the legacy register for a defined reconciliation window;
- reconcile donations against their linked legacy income rows;
- identify orphan, duplicate, reversed, replaced and receipt-linked records;
- reconcile cash, bank and MFS balances to independent statements/receipts;
- classify receivables, payables, advances, restricted funds and accumulated fund only where supporting evidence exists;
- prepare an opening-balance journal whose debits equal credits;
- obtain independent review and written approval;
- retain source-to-journal lineage for every imported balance.

Do not post every historical income/expense row as a new journal and also post opening balances; that would double count history. The approved policy must choose either a full historical conversion or a cutover opening-balance approach, with a documented treatment for comparative reports.

## 7. Adjustment and reversal treatment

The current legacy adjustment flow writes a reversal and replacement in the legacy register. When journal integration is eventually enabled:

- preserve the original posted journal;
- create a balanced reversal journal linked to the adjustment request and original journal;
- create the replacement journal using the approved replacement category mapping;
- keep maker-checker separation;
- lock both the request and source record during review;
- prevent duplicate approval and duplicate reversal through unique source identities;
- write audit events in the same transaction;
- do not allow editing or deletion of posted journal lines.

Donation corrections require a separate policy because donation/receipt-linked records are excluded from the current legacy adjustment flow.

## 8. Reconciliation and release gates

A staging pilot is not accepted until all of these pass:

1. Source-to-journal coverage: every eligible source has exactly one expected journal event.
2. No orphan journals and no missing journal links.
3. No duplicate source keys, including simultaneous retry/concurrent approval tests.
4. Each journal balances to the cent; Trial Balance debits equal credits.
5. Donation totals reconcile to receipt register, payment approvals and settlement evidence.
6. Legacy register totals reconcile to journal totals for the explicitly approved date range and conversion policy.
7. Reversal/replacement pairs reconcile to the approved adjustment request.
8. Fault injection at each transaction stage proves complete rollback.
9. A repeated migration and a repeated posting request are safe.
10. Backup restore rehearsal succeeds before any production cutover.
11. Finance approver and independent reviewer sign the reconciliation report.

No production write, migration or deployment may occur until all gates are recorded and separately authorized.

## 9. Rollback plan

Before pilot or cutover, take a verified database backup and record schema/version state. During the pilot, use a separate staging database and synthetic data. If a test fails, stop the posting worker/feature flag, preserve logs and audit evidence, restore the staging snapshot, and rerun the test after correction.

For production, rollback must be a rehearsed operational plan. Do not delete posted journals to reverse a failed release. Use a reviewed compensating journal only when accounting policy and approvers authorize it. A database restore is a recovery mechanism, not a substitute for transaction-level accounting controls.

## 10. Open decisions / blockers

- Approved canonical legacy category inventory and account mapping: **pending**.
- Confirmed cash/bank/MFS custody and settlement evidence policy: **pending**.
- Cutover date and historical conversion policy: **pending**.
- Journal source-link/idempotency schema: **design pending**.
- Donation correction/reversal policy: **pending**.
- Real MySQL staging concurrency, fault-injection and reconciliation tests: **pending**.
- Backup restore rehearsal and finance sign-off: **pending**.

## 11. Next implementation mission

1. Inventory distinct legacy category values from an authorized, sanitized staging copy (never expose donor PII).
2. Prepare a mapping worksheet for finance approver review; do not auto-select target accounts.
3. Specify the source-event identity and journal linkage schema.
4. Build a synthetic-only staging proof of atomic source + journal + audit writes.
5. Test duplicate retries, concurrent approvals, adjustment reversal/replacement, rollback and Trial Balance reconciliation.
6. Update Issue #7 with evidence and keep PR #8 Draft until Phase 0 acceptance gates are met.

**Release status:** architecture document only. No schema migration, automatic journal posting, historical backfill, production database operation, merge or deployment is included.
