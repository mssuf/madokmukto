# RED TEAM — Finance Category Inventory & Account Mapping Worksheet

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Status:** Source-derived inventory + approval worksheet; no account mapping approved  
**Related design:** `docs/FINANCE_LEDGER_INTEGRATION_ARCHITECTURE.md`

## 1. Purpose and scope

This worksheet prepares a controlled Finance Category Inventory and Account Mapping review. It is not a migration, posting feature, or authorization to change the chart of accounts.

**Evidence boundary:** This inventory was derived from the PHP source and migration files in the repository. No live or staging MySQL category query was run. Therefore it does not claim to list every category already stored in the database. Do not infer distinct historical categories from the free-text input field.

## 2. Source-derived category inventory

| Source workflow | Source field / value | What source confirms | Mapping status |
|---|---|---|---|
| Donation entry | `finance_transactions.category = 'অনুদান'` | Donation workflow writes a legacy income row with this fixed category and receipt reference | Unapproved |
| Other income | User-entered `category` | Free-text value; max 120 characters in current form validation | Uninventoried runtime values |
| Expense | User-entered `category` | Free-text value; max 120 characters in current form validation | Uninventoried runtime values |
| Donation payment approval | Payment submission provider / transaction reference | Manual review workflow; a provider label does not establish actual settlement account | No category/account inference |
| Adjustment reversal | Generated `সংশোধন বাতিল #<request id>` category | Legacy reversal row is created when adjustment is approved | Must link to exact original journal if/when integrated |
| Adjustment replacement | User-proposed category | Replacement row uses proposed free-text category | Requires approved mapping for the replacement category |

### Data still required from isolated staging

Run a read-only inventory against an authorized, sanitized staging copy only. Return category values and counts, grouped by transaction type. Do not export donor names, phone numbers, addresses, receipt details, descriptions, references, account credentials, or other personal data.

Suggested query for a later authorized staging session:

```sql
SELECT
  transaction_type,
  category,
  COUNT(*) AS row_count,
  MIN(transaction_date) AS first_seen,
  MAX(transaction_date) AS last_seen
FROM finance_transactions
GROUP BY transaction_type, category
ORDER BY transaction_type, category;
```

This query is a proposal only; it has not been executed. Confirm table and column names against the staging schema before use.

## 3. Existing Chart of Accounts candidates

Migration 020 seeds the following ledger accounts. Their presence is source-confirmed; their suitability for the Foundation's real accounting policy is not approved by this document.

| Code | Seeded account | Type | Intended mapping decision |
|---|---|---|---|
| 1100 | হাতে নগদ | Asset | Candidate only; cash custody and evidence policy required |
| 1200 | ব্যাংক হিসাব | Asset | Candidate only; bank account and statement reconciliation required |
| 1300 | মোবাইল আর্থিক সেবা | Asset | Candidate only; provider settlement and wallet ownership required |
| 2100 | প্রদেয় হিসাব | Liability | Candidate only; payable recognition policy required |
| 3100 | সঞ্চিত তহবিল | Equity | Candidate only; opening-balance approval required |
| 4100 | অনুদান আয় | Income | Candidate only; donation recognition and restriction policy required |
| 4200 | অন্যান্য আয় | Income | Candidate only; per-category approval required |
| 5100 | প্রকল্প ও কর্মসূচি ব্যয় | Expense | Candidate only; approved program-cost definitions required |
| 5200 | প্রশাসনিক ব্যয় | Expense | Candidate only; approved administrative-cost definitions required |

Group accounts 1000, 2000, 3000, 4000 and 5000 are grouping nodes, not posting targets. Do not post directly to group accounts.

## 4. Approval worksheet — intentionally blank

Finance approver must complete each row after reviewing the actual sanitized staging inventory.

| Legacy transaction type | Exact category (case/spacing preserved) | Account code | Account name | Effective from | Evidence / policy reference | Approved by | Approval date |
|---|---|---|---|---|---|---|---|
| Donation | অনুদান | **Pending** | **Pending** | Pending | Donation receipt + recognition policy | Pending | Pending |
| Income | To be inventoried | **Pending** | **Pending** | Pending | Category definition and supporting evidence | Pending | Pending |
| Expense | To be inventoried | **Pending** | **Pending** | Pending | Cost classification and supporting evidence | Pending | Pending |
| Adjustment reversal | Generated reversal category | **Pending** | **Pending** | Pending | Exact original journal linkage | Pending | Pending |
| Adjustment replacement | To be inventoried | **Pending** | **Pending** | Pending | Approved replacement category | Pending | Pending |

No blank or pending value may be interpreted as an implicit mapping. Unknown categories must be rejected from automatic posting and sent to an authorized manual review queue.

## 5. Required validation before a mapping can be approved

For every proposed category mapping, record:
- exact category string and transaction type;
- business meaning and inclusion/exclusion examples;
- target account code and account type;
- whether a cash/bank/MFS asset account is involved and what independent evidence identifies it;
- effective date and treatment of prior transactions;
- handling for inactive accounts, renamed categories and duplicate spellings;
- finance approver and independent reviewer.

A payment method or provider label is not proof of settlement. A donation purpose is not automatically a bank/cash account. A project name is not automatically an expense account. Do not infer tax, restricted-fund, liability, advance or receivable treatment without policy and supporting evidence.

## 6. Acceptance checks for the inventory workstream

- [ ] Staging schema verified before querying.
- [ ] Read-only query run against a sanitized staging copy.
- [ ] Personal data excluded from output.
- [ ] Distinct categories and counts reviewed by Finance.
- [ ] Duplicate spelling/spacing variants identified without silently merging them.
- [ ] Every proposed account code exists, is active, is a posting ledger (not a group), and has the correct account type.
- [ ] Cash/bank/MFS account selection supported by settlement evidence.
- [ ] Finance approver and independent reviewer sign the mapping register.
- [ ] Unknown/unapproved categories remain blocked from automatic posting.

## 7. Safety and release status

- No live database query or write was performed.
- No migration, schema change, category normalization, account mapping, journal creation or historical backfill was performed.
- No Public Website, Admin UI, routes, permissions, or existing data were changed.
- This document does not close any Phase 0 QA gate.
- PR #8 remains Draft/open; Issue #7 remains open; no merge or deployment is authorized.

## 8. Next mission

After access to an isolated, sanitized MySQL staging copy is available:
1. verify the actual schema;
2. execute the read-only category inventory;
3. populate this worksheet with observed categories only;
4. submit it for Finance approval;
5. only then design the source-link/idempotency schema and synthetic integration proof.

**Decision:** Preserve both existing ledgers until mapping, cutover, reconciliation and rollback are approved and tested.
