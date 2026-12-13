# Admin Route Authorization Audit — Phase 0

Audit ref: 2026-12-14  
Repository: `mssuf/madokmukto`  
Branch: `red-team/phase-0-dependency-matrix`  
Base: `main` at `e3e06451c3d6dece29dfdade16674fa798d50b23`

## Purpose and limits

This is a source-level inventory of the first authorization boundary and visible state-changing request guards across all 32 Admin PHP routes. It is not an authenticated runtime test, and it does not prove every POST action is independently authorized. Conditional action permissions must be exercised with role-specific staging accounts before release.

## Route-level authorization inventory

| Route | Login required | Route-level permission / gate | State-changing request guard observed | Notes |
|---|---:|---|---|---|
| `account.php` | Yes | Authenticated account only | POST + CSRF | Self-account workflow; verify password/current-user boundaries in runtime QA. |
| `accounts.php` | Yes | `finance.account.manage` | POST + CSRF | Finance account administration. |
| `activities.php` | Yes | `content.manage` | POST + CSRF | Content management. |
| `analytics-live.php` | Yes | `analytics.view` | No POST handler observed | Read-only analytics view. |
| `analytics.php` | Yes | `analytics.view` | No POST handler observed | Read-only analytics view. |
| `audit-integrity.php` | Yes | `audit.view` | No POST handler observed | Audit integrity inspection. |
| `audit-logs.php` | Yes | `audit.view` | No POST handler observed | Audit log read access. |
| `campaigns.php` | Yes | `content.manage` | POST + CSRF | Campaign/content workflow. |
| `community-data.php` | Yes | `community.view` | POST + CSRF; action-specific central `community.manage` / `community.verify` | Sensitive household/evidence workflows; test every action and private-data visibility. |
| `contact-messages.php` | Yes | `contact.manage` | POST + CSRF | Status changes also require audit/transaction contracts. |
| `dashboard.php` | Yes | Authenticated dashboard; widgets use central permission checks | No POST handler observed | Dashboard visibility is not a substitute for route authorization. |
| `database-update.php` | Yes | `database.manage` | POST + CSRF | Super-admin database operation boundary; staging-only tests. |
| `donation-payments.php` | Yes | Conditional `donation.channels.manage` / `donation.review` | POST + CSRF | Must test each POST action against both permissions and unauthorized roles. |
| `evidence-download.php` | Yes | `evidence.view` | No POST handler observed | Verify object-level authorization and private file access. |
| `finance-adjustments.php` | Yes | Conditional `finance.adjustment.request` / `finance.adjustment.review` | POST + CSRF | Maker/checker separation requires runtime tests. |
| `finance-reconciliation.php` | Yes | `finance.view` | No POST handler observed | Read-only reconciliation view at route boundary. |
| `finance-report.php` | Yes | `finance.view` | No POST handler observed | Read-only reporting view. |
| `finance.php` | Yes | `finance.view`; POST mutations additionally require `finance.journal.create` | POST + CSRF | Follow-up fix adds an explicit write gate; staging role tests remain required. |
| `gallery.php` | Yes | `content.manage` | POST + CSRF | Upload/delete and file validation need staging tests. |
| `index.php` | No (login entry) | Login flow | POST + CSRF | Verify invalid credentials, session rotation, throttling and logout. |
| `logout.php` | Session-aware (no protected-page redirect) | Session-aware logout endpoint | POST-only + CSRF; clears session data, expires cookie and destroys session | Source-level logout contract added; authenticated browser verification remains required. |
| `members.php` | Yes | `content.manage` | POST + CSRF | CRUD, status and audit transaction tests required. |
| `news.php` | Yes | `content.manage` | POST + CSRF | Verify draft/publish visibility and content validation. |
| `notices.php` | Yes | `content.manage` | Conditional POST + CSRF | Schema-ready condition must not bypass authorization. |
| `notifications.php` | Yes | Conditional `notification.manage` | Conditional POST + CSRF | Test read/mark/manage actions independently. |
| `organization.php` | Yes | `content.manage` | Conditional POST + CSRF | Schema-ready condition must not bypass authorization. |
| `pages.php` | Yes | `content.manage` | POST + CSRF | Verify HTML sanitization and publication behavior. |
| `receipt.php` | Yes | `finance.view` | No POST handler observed | Verify receipt ownership/record-level access. |
| `trial-balance.php` | Yes | `finance.trial_balance` | No POST handler observed | Finance report access is more restrictive than general finance view. |
| `users.php` | Yes | `admin_users.manage` | POST + CSRF | Central policy grants this only to `super_admin`; verify self-lockout and role-change audit. |
| `volunteers.php` | Yes | `content.manage` | POST + CSRF | CRUD, status and audit transaction tests required. |
| `vouchers.php` | Yes | Conditional `finance.journal.create` / `finance.journal.review` | POST + CSRF | Verify creator cannot approve own journal and invalid/unbalanced entries roll back. |

## Central permission map

Current role names: `super_admin`, `admin`, `editor`, `accounts`, `reviewer`.

The central permission resolver in `includes/admin_auth.php` is deny-by-default for unknown roles and unknown permission names. The current contract contains 44 allow/deny cases, including explicit denial of `finance.journal.create` to `reviewer` and `editor`. Community Data route/action checks were centralized in PR #8.

## Follow-up source audit — 2026-12-14

A second action-level review identified that `admin/finance.php` exposed donation and income/expense creation through a route-level `finance.view` check alone. Because the `accounts` role is allowed to view finance data, route access alone was too broad for these write actions.

- Added a server-side `finance.journal.create` permission check before processing any Finance POST action.
- Preserved the existing permission grants: `super_admin`, `admin`, and `accounts` can create; `editor` and `reviewer` cannot.
- Extended the route authorization regression contract to require this action-level gate.
- Extended the central RBAC matrix with negative cases for `reviewer` and `editor`.
- Extended static action-gate assertions for donation channel management/review, adjustment request/review, notification sending, and journal create/review.

This is a source-level correction only. No database, public UI, Admin UI, production data, or deployment was changed. CI Run #855 passed on code head `4f0ddfb` (all 21 workflow steps). A further source-level regression assertion for successful login session-ID rotation and CSRF-token regeneration was then added; CI for that new commit is pending. Authenticated staging verification remains pending.

## High-priority verification gaps

1. **Action-level enforcement:** A route may be accessible to a broader role while only selected POST actions should be allowed. Confirm each action's server-side guard; hidden buttons are not authorization.
2. **Object-level access:** Follow-up source review confirms `evidence-download.php` checks the broad `evidence.view` permission but does not scope the evidence row to an assigned issue/locality; `receipt.php` checks `finance.view` and looks up a receipt number without donor/record ownership scope. `community-data.php` currently loads global recent household/issue/evidence records for users with `community.verify`; it does not apply locality or case-assignment filters. These are role-wide access boundaries, not proof of unauthorized access under the current role model, but least-privilege locality/case scoping is not implemented. Define an approved assignment/scope model before enforcing it; do not guess ownership semantics.
3. **Finance segregation:** Test journal creator/reviewer separation, adjustment maker/checker, donation review and account administration with distinct synthetic accounts.
4. **Session/CSRF:** Source review confirms login rotates the session ID and CSRF token, logout is POST + CSRF and destroys the session, and each protected request re-checks account status/password fingerprint. Runtime tests must still confirm browser cookie invalidation, CSRF rejection and disabled-user immediate revocation.
5. **Audit atomicity:** Confirm every sensitive mutation and its audit record commit or roll back together.
6. **Schema readiness:** Conditional schema checks in notices/organization/notifications must fail closed when required tables or columns are unavailable.
7. **Runtime proof:** All above remain unverified until authenticated staging tests with synthetic records are completed.

## Acceptance checklist

- [ ] Positive and negative route tests for all five roles.
- [ ] Positive and negative POST/action tests for every state-changing module.
- [ ] Object-level authorization tests for private evidence and finance/member records.
- [ ] Session, CSRF, login/logout and disabled-account tests.
- [ ] Finance maker/checker and transaction rollback tests.
- [ ] Audit-log integrity checks after successful and rejected actions.
- [ ] No production records changed during QA.
- [ ] Redacted test evidence attached to Issue #7.

## Decision

This audit records the source-level boundary only. It does not close Issue #7, certify runtime authorization, or authorize merge/deployment. Continue with synthetic staging tests and preserve all existing routes and UI.
