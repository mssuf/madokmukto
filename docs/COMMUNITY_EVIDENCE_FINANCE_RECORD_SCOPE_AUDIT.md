# RED TEAM — Community, Evidence & Finance Record-Scope Audit

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Audit date:** 2026-12-14  
**Mode:** Source inspection only; no production database access or writes.

## 1. Executive finding

The current application enforces role/capability permissions at route and action boundaries, but it does not yet enforce national locality, case, evidence-parent, or Finance-unit assignments at record level. This is consistent with the documented Phase 0 design boundary: record-scope policy is not approved for runtime enforcement yet.

The highest-priority source locations for the next staging-ready scope implementation are:

- `admin/community-data.php`: global recent household and development issue lists; sensitive supporting history/evidence/inspection/support data are additionally gated by `community.verify`, but the queries are not locality/case-assignment filtered.
- `admin/evidence-download.php`: validates evidence metadata, private path, size, hash and audit event, but after `evidence.view` it resolves the evidence row by ID without checking the parent issue's locality/case assignment.
- `admin/receipt.php`: checks `finance.view` and resolves a donation by receipt number; no Finance-unit/creator/verified-donor scope is applied.
- `admin/finance.php`: checks `finance.view`; its list totals, donation count, recent donation list and transaction list are global or date-filtered, not Finance-unit filtered. POST writes additionally require `finance.journal.create`.
- `admin/donation-payments.php`: requires `donation.review` for the route and separates channel management; the review queue is global and has no Finance-unit assignment predicate.

These findings describe the current role-wide model and missing future scope controls. They do not, by themselves, establish a violation of the currently configured role policy. Do not impose guessed ownership or locality rules.

## 2. Route-to-capability-to-record-scope matrix

| Route / data | Existing capability boundary | Source-observed record selection | Record-scope status | Safe next action |
|---|---|---|---|---|
| `admin/community-data.php` household cases | `community.view`; contact name/phone and sensitive history depend on `community.verify`; mutations separately use `community.manage` / `community.verify` | Recent cases ordered by creation, capped at 100; no assignment/locality predicate | Not implemented | Add locality/case evaluator only after policy approval; test list and every action |
| `admin/community-data.php` development issues | Same route/action capabilities | Recent issues ordered by creation, capped at 100; no assignment/locality predicate | Not implemented | Scope list, detail and mutations through authoritative issue locality |
| Community support records/history | `community.verify` gate for sensitive panels/actions | Queries join household cases; no assignment predicate | Not implemented | Inherit parent household-case scope; never create a second independent scope |
| Issue history, progress, inspections | `community.verify` gate for sensitive panels/actions | Queries join development issues; no assignment predicate | Not implemented | Inherit parent development-issue scope |
| Issue evidence listing | `community.verify` gate for evidence listing | Evidence joins uploader/issue data; no assignment predicate | Not implemented | Inherit parent issue scope |
| `admin/evidence-download.php` | `evidence.view` | Evidence row selected by evidence ID; validates filename, MIME, path, file size and SHA-256; required audit event before streaming | Parent issue locality/case scope absent | Resolve evidence → parent issue → authoritative locality and apply the same evaluator before download |
| `admin/receipt.php` | `finance.view` | Donation selected by receipt number; receipt number is not authentication | Finance-unit/creator/donor scope absent | Owner must approve Finance receipt policy before implementation |
| `admin/finance.php` | `finance.view`; POST also requires `finance.journal.create` | Totals/count/recent donations are global; transaction list is date/type/category filtered, not unit-filtered | Finance-unit scope absent | Define Finance-unit ownership and report semantics before adding predicates |
| `admin/donation-payments.php` | Route requires `donation.review`; channel changes separately require `donation.channels.manage` | Payment submission review queue is global | Finance-unit scope absent | Confirm whether payment review is national or unit-bound; preserve maker/checker tests |

## 3. Existing safeguards verified in source

- Central `admin_role_can()` is deny-by-default for unknown role/permission combinations.
- Community route access uses `community.view`; management and verification actions have separate role capability checks.
- Household contact name/phone and sensitive Community panels are not rendered to roles without `community.verify`.
- Community writes use prepared statements and required audit events in the inspected action paths.
- Household verification and issue workflow mutations use row locks/transactions in the inspected paths.
- Evidence download validates stored filename format, allowed MIME, real path, symlink boundary, file size and SHA-256 before streaming; it records a required audit event.
- Receipt rendering escapes database values and uses a prepared lookup; the receipt number itself must not be treated as an access secret.
- Finance writes require `finance.journal.create`, and the inspected donation/transaction writes pair the financial rows with required audit logging in a transaction.
- Donation payment review is capability-gated and uses a row lock for the selected submission; existing concurrency and rollback tests remain important.

## 4. Gaps and implementation requirements

### Community locality/case scope
- One server-side scope evaluator must be used consistently for list, detail, create, update, verify, support, inspection, progress, evidence-list and evidence-download paths.
- List queries must filter in SQL; filtering only after fetching global records is not acceptable.
- Child records inherit the authoritative parent record's scope: support/history from household case; issue history/progress/inspection/evidence from development issue.
- A locality ID supplied by the browser is not proof of authorization. Validate the selected record and its authoritative ancestry server-side.
- Invalid/missing ancestry, inactive locality, expired/revoked assignment, unresolved parent, or ambiguous scope must deny by default after the approved enforcement rollout.
- Preserve existing role capability checks; scope is an additional condition, not a replacement for capability.

### Finance scope
- Community locality scope must not be reused as Finance scope.
- Decide whether Finance is organized by national responsibility, explicit Finance units, creator/recorder, donor-claim verification, or a documented hybrid.
- Apply one approved rule consistently to receipt rendering, donation list, payment review, Finance totals, transaction lists, reports, reconciliation and exports.
- A receipt number alone must never authorize private donor-data access.

### Rollout and migration
- No assignment schema or production permission change in this audit phase.
- First obtain sanitized, aggregate-only production inventory under authorized read-only access.
- Build disposable MySQL fixtures with synthetic accounts and records.
- Test all five existing roles, parent/descendant localities, exact-only scope, case exceptions, revoked/expired assignments, invalid ancestry, evidence-parent inheritance, Finance-unit separation and direct-ID substitution.
- Produce an account-by-account dry-run impact report before enforcement.
- Stage additive migrations and restore/rollback rehearsal before any production release.

## 5. Verification boundary

Inspected source files: `admin/community-data.php`, `admin/evidence-download.php`, `admin/receipt.php`, `admin/finance.php`, `admin/donation-payments.php`, `includes/admin_auth.php`, `tests/community-data-contract.php`, `tests/admin-route-authorization-contract.php`, and `docs/ADMIN_ROUTE_AUTHORIZATION_AUDIT.md`.

This is not authenticated production testing. Production accounts, applied migrations, locality records, finance units, FTP mapping and live database contents were not accessed. No production query, write, migration, permission change, account assignment, merge or deployment was performed.

## 6. Next action

Continue with a disposable MySQL authenticated runtime matrix that proves the current role capability boundaries and prepares the future scope evaluator test cases. Do not enable record-level enforcement until the Foundation approves the Community role/scope policy and Finance receipt policy and the dry-run impact report is reviewed.
