# Admin Role × Route × Action Permission Matrix

**Repository:** https://github.com/mssuf/madokmukto  
**Baseline:** `main` @ `52ba1a38e61cf1c557bd8306fdca14e74f315044`  
**Reviewed:** 2026-12-19  
**Scope:** Static source inspection of Admin route guards and the central role grant map. This is not a claim of complete Production acceptance.

## 1. How to read this matrix

- **Route gate** is the permission passed to `admin_require_permission()`, or the central `admin_role_can()` check where a route uses action-level gates.
- **Allow** lists roles granted by `admin_role_can()`: `super_admin`, `admin`, `editor`, `accounts`, `reviewer`.
- **Action gate** means the route may be accessible while a particular write/review/publish action is separately restricted.
- A blank/unlisted permission is denied by default by `admin_role_can()`.
- Protected Admin module routes require an authenticated session. Exceptions are explicit: `index.php` is the public login entry, while `logout.php` is a POST + CSRF-protected session-ending endpoint and does not require an already authenticated user. Navigation visibility is not a security boundary; server-side checks are authoritative.

## 2. Central role grants

| Permission | super_admin | admin | editor | accounts | reviewer |
|---|:---:|:---:|:---:|:---:|:---:|
| dashboard.view | ✓ | ✓ | ✓ | ✓ | ✓ |
| development.progress.view | ✓ | ✓ | — | — | — |
| system.health.view | ✓ | — | — | — | — |
| backup.manage | ✓ | — | — | — | — |
| analytics.view | ✓ | ✓ | — | — | — |
| notification.manage | ✓ | ✓ | — | — | — |
| content.manage | ✓ | ✓ | ✓ | — | — |
| community.view | ✓ | ✓ | ✓ | — | ✓ |
| community.manage | ✓ | ✓ | ✓ | — | — |
| community.verify | ✓ | ✓ | — | — | ✓ |
| community.import | ✓ | — | — | — | — |
| finance.view | ✓ | ✓ | — | ✓ | — |
| finance.account.manage | ✓ | ✓ | — | — | — |
| finance.journal.create | ✓ | ✓ | — | ✓ | — |
| finance.journal.review | ✓ | ✓ | — | — | — |
| finance.trial_balance | ✓ | ✓ | — | ✓ | — |
| finance.adjustment.request | ✓ | ✓ | — | ✓ | — |
| finance.adjustment.review | ✓ | ✓ | — | — | — |
| donation.review | ✓ | ✓ | — | ✓ | — |
| donation.channels.manage | ✓ | ✓ | — | — | — |
| audit.view | ✓ | ✓ | — | — | — |
| contact.manage | ✓ | ✓ | — | — | — |
| evidence.view | ✓ | ✓ | — | — | ✓ |
| admin_users.manage | ✓ | — | — | — | — |
| database.manage | ✓ | — | — | — | — |
| website.settings.manage | ✓ | ✓ | — | — | — |
| website.seo.manage | ✓ | ✓ | — | — | — |
| website.navigation.manage | ✓ | ✓ | — | — | — |
| homepage.content.manage | ✓ | ✓ | ✓ | — | — |
| homepage.content.approve | ✓ | ✓ | — | — | — |
| homepage.content.publish | ✓ | ✓ | — | — | — |
| founder.sources.manage | ✓ | ✓ | — | — | — |
| founder.sources.review | ✓ | ✓ | ✓ | — | ✓ |

## 3. Route-to-permission mapping

| Admin route | Route permission / gate | Action-level distinction |
|---|---|---|
| `dashboard.php` | authenticated | dashboard grant is available centrally; route currently checks login |
| `development-progress.php` | development.progress.view | Super Admin/Admin |
| `system-health.php` | system.health.view | Super Admin only |
| `backup-operations.php` | backup.manage | Super Admin only; POST requires CSRF |
| `analytics.php`, `analytics-live.php` | analytics.view | Super Admin/Admin |
| `notifications.php` | authenticated session | Reading and marking the current user's notifications are available to authenticated users; `notification.manage` gates sending notifications (Super Admin/Admin). |
| `activities.php`, `campaigns.php`, `gallery.php`, `members.php`, `news.php`, `notices.php`, `organization.php`, `pages.php`, `volunteers.php` | content.manage | Super Admin/Admin/Editor; POST routes validate CSRF |
| `community-data.php` | community.view | Separate actions: manage = Super Admin/Admin/Editor; verify = Super Admin/Admin/Reviewer |
| `locality-import.php` | community.import | Super Admin only |
| `finance.php`, `finance-reconciliation.php`, `finance-report.php`, `receipt.php` | finance.view | Journal create is separately gated by finance.journal.create |
| `accounts.php` | finance.account.manage | Super Admin/Admin |
| `trial-balance.php` | finance.trial_balance | Super Admin/Admin/Accounts |
| `vouchers.php` | finance.journal.create / finance.journal.review | Create: Super Admin/Admin/Accounts; review: Super Admin/Admin |
| `finance-adjustments.php` | finance.adjustment.request / finance.adjustment.review | Request: Super Admin/Admin/Accounts; review: Super Admin/Admin |
| `donation-payments.php` | donation.review | Review: Super Admin/Admin/Accounts; `donation.channels.manage` separately gates the `save_channel` action (Super Admin/Admin). |
| `audit-logs.php`, `audit-integrity.php` | audit.view | Super Admin/Admin |
| `contact-messages.php` | contact.manage | Super Admin/Admin |
| `evidence-download.php` | evidence.view | Super Admin/Admin/Reviewer; verify object-level authorization separately |
| `users.php` | admin_users.manage | Super Admin only |
| `database-preflight.php`, `database-update.php` | database.manage | Super Admin only; database-update POST requires CSRF |
| `site-settings.php` | website.settings.manage | Super Admin/Admin |
| `seo-settings.php` | website.seo.manage | Super Admin/Admin |
| `site-menu.php` | website.navigation.manage | Super Admin/Admin |
| `homepage-builder.php` | homepage.content.manage | Manage: Super Admin/Admin/Editor; approve/publish: Super Admin/Admin |
| `founder-sources.php` | founder.sources.review route; source management is separate | Manage: Super Admin/Admin; review: Super Admin/Admin/Editor/Reviewer |
| `account.php` | authenticated | Self-service account operations; POST validates CSRF |
| `logout.php` | no login requirement | Session-ending endpoint accepts POST and verifies CSRF before destroying the session. |
| `index.php` | Admin entry/login | Authentication entry point |

## 4. Cross-cutting security controls observed

- Central policy is default-deny for unknown role/permission pairs.
- Protected routes call `admin_require_login()`; most sensitive routes then enforce a permission.
- Mutating forms inspected in the route set use `admin_verify_csrf()`; this matrix does not certify every form or every alternate request path.
- Community, finance, donations, homepage publishing and Founder Hub have action-level gates beyond route access.
- Evidence download and other object-level access must be tested against ownership, record status and direct identifier tampering; a broad route grant alone is not sufficient evidence.
- Admin user and database operations are restricted to Super Admin by the central grants.

## 5. Gaps and acceptance tests

The following are explicit follow-up tasks, not assumed passes:

1. Add a machine-readable route inventory test that fails when a new Admin route lacks a declared authentication and permission policy.
2. Expand HTTP tests across all five roles for each sensitive route, including GET, POST, direct URL access and method variations.
3. Test every action-level gate independently: approve, publish, verify, review, import, delete, download and financial adjustment.
4. Test object-level authorization for evidence downloads, receipts, media and community records using mismatched IDs.
5. Verify CSRF rejection for every state-changing endpoint and confirm no database mutation after rejection.
6. Verify session expiry, session ID rotation, disabled users and immediate role/permission changes.
7. Compare navigation visibility with server-side enforcement, but never treat hidden links as authorization.
8. Keep Production authenticated acceptance separate from isolated CI. The current Admin QA document explicitly states that full Production acceptance remains blocked.

## 6. Evidence boundary

This matrix is a source-derived baseline for the cited main commit, not a live role-by-role test result. It does not authorize Production access, data changes or migration. Before release, rerun the relevant HTTP/MySQL tests on the exact proposed HEAD and update this matrix if route guards or role grants change.

## 7. Source files inspected

- `includes/admin_auth.php` — central role grants, default-deny enforcement, login and CSRF helpers.
- Admin route guards and action checks in the route files listed above.
- `ADMIN_SYSTEM_QA.md` — current distinction between isolated CI evidence and incomplete Production acceptance.
