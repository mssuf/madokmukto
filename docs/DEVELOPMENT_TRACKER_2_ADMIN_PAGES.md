# Development Tracker 2.0 — Admin Page Architecture

**Status:** Proposed page map; preserve existing dashboard and central Admin shell.

## 1. Navigation and route strategy

Keep `/admin/development-progress.php` as the stable overview entry point and existing `development.progress.view` permission. Add child pages only after route, menu and permission contracts are designed. Use shared `includes/admin_layout.php` and `includes/admin_auth.php`; no standalone auth/session implementation.

## 2. Twenty-four page modules

| # | Page | Core responsibility | Minimum access concept |
|---:|---|---|---|
| 1 | Overview Dashboard | Approved scope, Production completion, blocked items, freshness | development.progress.view |
| 2 | Modules Management | Module taxonomy and owners | development.modules.manage |
| 3 | Feature Management | Feature lifecycle and acceptance criteria | development.features.manage |
| 4 | Task Management | Tasks, assignees, due dates and dependencies | development.tasks.manage |
| 5 | Project Roadmap | Milestones, sequencing and critical path | development.roadmap.view/manage |
| 6 | GitHub Integration | Repository/branch/PR/check status, read-only | development.integrations.view/manage |
| 7 | CI/CD Monitoring | Workflow runs, jobs and check freshness | development.ci.view |
| 8 | Deployment Center | Deployment records and environment status | development.deployments.view |
| 9 | QA & Testing Center | Test plans, runs, failures and acceptance | development.qa.view/manage |
| 10 | Security Audit Center | Findings, severity, remediation evidence | development.security.view/manage |
| 11 | Database Monitoring | Preflight and migration evidence, read-only | database.manage for live preflight; tracker view separate |
| 12 | Backup & Recovery | Existing backup metadata and restore evidence | existing backup permissions |
| 13 | National Data Pipeline | Dataset intake, validation and import readiness | existing locality/community permissions |
| 14 | Bug & Issue Tracker | Reuse development_issues and related tables | existing issue permissions |
| 15 | UI/UX Review | Review notes and design acceptance | development.ux.view/manage |
| 16 | Performance & SEO | SEO/Pagespeed evidence, crawl and performance | development.performance.view |
| 17 | Automation Center | Jobs, schedules, source freshness, safe retries | development.automation.view/manage |
| 18 | Notification Center | Tracker alerts and delivery outcomes | existing notification permissions |
| 19 | Reports & Analytics | Evidence-backed progress and trends | development.reports.view |
| 20 | Documentation Center | Specification, status, audit and release docs | development.docs.view/manage |
| 21 | Approval Center | Immutable review/Production acceptance decisions | development.approvals.view/approve |
| 22 | User & Permission Management | Tracker-specific permission assignments | existing user/permission administration |
| 23 | Activity & Audit Logs | Existing central audit log and hash-chain status | existing audit permissions |
| 24 | System Settings | Thresholds, labels, freshness and integration switches | super_admin-only settings |

Permission names above are design labels, not confirmed registered permissions. Before implementation, reconcile each with the central permission registry and role policy. Default deny.

## 3. UX requirements

- Bengali-first interface with accurate UTF-8 text; English technical labels may be shown as secondary text.
- Keep current dashboard visual language and navigation; no replacement redesign.
- Every status badge has explanatory text and evidence link.
- Filters: module, lifecycle, priority, owner, environment, source and stale/blocked.
- Server-side pagination, search, empty states and visible reset action.
- Mobile responsive tables/cards; preserve accessible keyboard navigation and contrast.
- Show “Last synchronized” and “Evidence stale” prominently.
- Do not expose raw provider payloads, credentials, private logs or sensitive evidence files.

## 4. Dashboard cards

Production completion, approved features, deployed-not-verified, QA passed, blocked, failed automation, stale integrations, open critical security findings, latest deployment and latest Production smoke. Each count must link to the filtered source records.

## 5. Acceptance requirements

Every page must have a route contract, permission contract, CSRF contract for mutations, query/pagination contract, empty/error state, responsive QA and audit expectation. Sensitive pages additionally require object-level access tests and safe download tests.

 
## 6. Route/action/role permission matrix — review draft

Role abbreviations: SA=super_admin, A=admin, E=editor, AC=accounts, R=reviewer. Existing grants below are taken from the current `includes/admin_auth.php` registry. Proposed `development.*` permissions are **UNREGISTERED** and deny-by-default until separately approved. Existing domain permissions are listed as candidates; do not infer access to a Tracker route from a similar label.

| # | Page / route target | View | Mutate/action | Role boundary / status |
|---:|---|---|---|---|
| 1 | `development-progress.php` | `development.progress.view` | none on current evidence register | Existing: SA,A |
| 2 | `development-modules.php` | `development.modules.view` (proposed) | `development.modules.manage` (proposed) | Both unregistered; SA/A candidate only |
| 3 | `development-features.php` | `development.features.view` (proposed) | `development.features.manage` (proposed) | Unregistered; SA/A candidate |
| 4 | `development-tasks.php` | `development.tasks.view` (proposed) | `development.tasks.manage` (proposed) | Unregistered; SA/A candidate |
| 5 | `development-roadmap.php` | `development.roadmap.view` (proposed) | `development.roadmap.manage` (proposed) | Unregistered; SA/A candidate |
| 6 | `development-integrations.php` | `development.integrations.view` (proposed) | `development.integrations.manage` (proposed) | Unregistered; SA-only for config candidate |
| 7 | `development-ci.php` | `development.ci.view` (proposed) | No write; read-only sync | Unregistered; SA/A/R view candidate |
| 8 | `development-deployments.php` | `development.deployments.view` (proposed) | No deployment trigger authorized | Unregistered; SA/A view candidate |
| 9 | `development-qa.php` | `development.qa.view` (proposed) | `development.qa.manage` (proposed) | Unregistered; R review candidate, SA/A manage |
| 10 | `development-security.php` | `development.security.view` (proposed) | `development.security.manage` (proposed) | Unregistered; SA/A candidate |
| 11 | `development-database.php` | `development.database.view` (proposed) | no migration/write action | Unregistered; live DB diagnostic remains existing `database.manage` (SA only) |
| 12 | `development-backups.php` | `development.backups.view` (proposed) | no backup/restore action authorized | Unregistered; existing `backup.manage` SA only |
| 13 | `development-national-data.php` | existing community/locality view policy to be confirmed | existing `community.import` is SA only; no import authorized | Reconcile route contracts before assignment |
| 14 | `development-issues.php` | issue-specific existing policy to be confirmed | issue-specific existing policy to be confirmed | Reuse `development_issues`; do not invent permission |
| 15 | `development-ux.php` | `development.ux.view` (proposed) | `development.ux.manage` (proposed) | Unregistered; SA/A candidate |
| 16 | `development-performance.php` | `development.performance.view` (proposed) | No external config write | Unregistered; SA/A candidate |
| 17 | `development-automation.php` | `development.automation.view` (proposed) | `development.automation.manage` (proposed) | Unregistered; SA-only for schedule/config candidate |
| 18 | `development-notifications.php` | Existing `notification.manage` (SA,A) | Existing `notification.manage` (SA,A) | Registered; confirm action scope before reuse |
| 19 | `development-reports.php` | `development.reports.view` (proposed) | none | Unregistered; SA/A candidate |
| 20 | `development-docs.php` | `development.docs.view` (proposed) | `development.docs.manage` (proposed) | Unregistered; SA/A candidate |
| 21 | `development-approvals.php` | `development.approvals.view` (proposed) | `development.approvals.decide` (proposed) | Unregistered; separate approver role and self-approval prohibition required |
| 22 | Existing Admin user/permission route | Existing `admin_users.manage` | Existing `admin_users.manage` | Registered SA only; no parallel user system |
| 23 | Existing audit-log route | Existing `audit.view` | read-only | Registered SA,A; reuse central audit chain |
| 24 | `development-settings.php` | `development.settings.view` (proposed) | `development.settings.manage` (proposed) | Unregistered; SA-only candidate |

### Existing central permission registry snapshot

Registered permissions relevant to this review: `development.progress.view` (SA,A), `database.manage` (SA), `backup.manage` (SA), `community.view` (SA,A,E,R), `community.manage` (SA,A,E), `community.verify` (SA,A,R), `community.import` (SA), `notification.manage` (SA,A), `admin_users.manage` (SA), `audit.view` (SA,A), `evidence.view` (SA,A,R). The remaining `development.*` names in this matrix are not registered.

This is a proposed role map, not permission approval. Before implementation, inspect every existing route contract and action, document least-privilege grants, test all five current roles, then obtain explicit authorization for registry changes. Sidebar visibility is never an access control.


## 7. Repository route and authorization verification — Continuation 07

This section distinguishes the 24 logical Tracker modules from actual PHP route files. The 24-row matrix above is a target architecture, **not a claim that 24 dedicated Tracker routes currently exist**.

| Tracker area | Verified existing route(s) | Source authorization observed | Review outcome |
|---|---|---|---|
| Overview | `admin/development-progress.php` | login + `development.progress.view` | Existing route preserved |
| Database monitoring | `admin/database-preflight.php` | login + `database.manage` | Existing live preflight is SA-only; keep read-only |
| Backup & recovery | `admin/backup-operations.php` | login + `backup.manage`; CSRF on POST | Existing SA-only management route; Tracker must not trigger backup/restore |
| National/community data | `admin/community-data.php`, `admin/locality-import.php` | `community.view`; action-level `community.manage` / `community.verify`; import route uses `community.import` | Reuse existing locality/community domain; import remains SA-only |
| Bug/issue records | `admin/community-data.php` | `community.view`; issue create uses `community.manage`; status/progress/evidence actions use `community.verify` | No separate `development-issues.php` route verified; issue feature is embedded in community-data |
| Notifications | `admin/notifications.php` | login; `notification.manage` gates management UI/actions; CSRF on POST | Existing permission SA,A; personal read actions remain subject to route logic |
| User/permission administration | `admin/users.php` | login + `admin_users.manage`; CSRF on POST | Existing SA-only route |
| Audit logs | `admin/audit-logs.php` | login + `audit.view` | Existing SA,A read route |
| Evidence download | `admin/evidence-download.php` | login + `evidence.view` | Existing SA,A,R permission; record-level policy must still be tested |

The following dedicated Tracker route targets in the draft matrix were **not present in the inspected `admin/` directory listing**: `development-modules.php`, `development-features.php`, `development-tasks.php`, `development-roadmap.php`, `development-integrations.php`, `development-ci.php`, `development-deployments.php`, `development-qa.php`, `development-security.php`, `development-database.php`, `development-backups.php`, `development-national-data.php`, `development-issues.php`, `development-ux.php`, `development-performance.php`, `development-automation.php`, `development-notifications.php`, `development-reports.php`, `development-docs.php`, `development-approvals.php`, and `development-settings.php`. They remain planned logical destinations, not existing endpoints.

### Role decisions supported by source

The central registry currently has five roles: `super_admin`, `admin`, `editor`, `accounts`, `reviewer`. Confirmed grants relevant to this route review:
- `development.progress.view`: SA,A.
- `database.manage`, `backup.manage`, `community.import`, `admin_users.manage`: SA only.
- `community.view`: SA,A,E,R.
- `community.manage`: SA,A,E.
- `community.verify`: SA,A,R.
- `notification.manage`, `audit.view`: SA,A.
- `evidence.view`: SA,A,R.

No new `development.*` permission was registered. No proposed role mapping in the matrix is approved by this source inspection. Before implementation, obtain explicit approval for each new permission and test all five roles against each route/action. Existing route guards remain authoritative until then.


## 8. Continuation 08 — exact current RBAC matrix

The central registry `admin_role_can()` was read from `includes/admin_auth.php`. Role abbreviations: SA = super_admin, A = admin, E = editor, AC = accounts, R = reviewer. A blank cell means denied by default.

| Existing permission | SA | A | E | AC | R |
|---|:---:|:---:|:---:|:---:|:---:|
| `development.progress.view` | ✓ | ✓ | — | — | — |
| `database.manage` | ✓ | — | — | — | — |
| `backup.manage` | ✓ | — | — | — | — |
| `community.view` | ✓ | ✓ | ✓ | — | ✓ |
| `community.manage` | ✓ | ✓ | ✓ | — | — |
| `community.verify` | ✓ | ✓ | — | — | ✓ |
| `community.import` | ✓ | — | — | — | — |
| `notification.manage` | ✓ | ✓ | — | — | — |
| `admin_users.manage` | ✓ | — | — | — | — |
| `audit.view` | ✓ | ✓ | — | — | — |
| `evidence.view` | ✓ | ✓ | — | — | ✓ |
| `donation.review` | ✓ | ✓ | — | ✓ | — |
| `donation.channels.manage` | ✓ | ✓ | — | — | — |
| `analytics.view` | ✓ | ✓ | — | — | — |
| `system.health.view` | ✓ | — | — | — | — |

### Verified route/action policy

| Existing route | Read access | Write / privileged action | CSRF / audit evidence |
|---|---|---|---|
| `development-progress.php` | SA,A via `development.progress.view` | No Tracker mutations verified | Existing dashboard route preserved |
| `database-preflight.php` | SA via `database.manage` | Read-only preflight UI | No Production DB write authorized |
| `backup-operations.php` | SA via `backup.manage` | Metadata/test record actions | POST CSRF; central audit writer |
| `community-data.php` | SA,A,E,R via `community.view` | Locality/household/issue create or locality edit: SA,A,E; household/issue verification, progress, evidence and inspection: SA,A,R | POST CSRF; central audit writer |
| `locality-import.php` | SA via `community.import` | Current page displays CLI-generated preview only; no canonical locality import mutation on this route | Route is read-only in inspected implementation |
| `notifications.php` | Any authenticated role can load route | Management actions SA,A via `notification.manage` | POST CSRF; central audit writer |
| `users.php` | SA via `admin_users.manage` | Create/update Admin users | POST CSRF; central audit writer |
| `audit-logs.php` | SA,A via `audit.view` | Read-only | Central audit data |
| `evidence-download.php` | SA,A,R via `evidence.view` | Download permitted evidence record | Access guard and central audit on download |
| `donation-payments.php` | SA,A,AC via `donation.review` | Channel settings SA,A via `donation.channels.manage`; payment review SA,A,AC | POST CSRF; central audit writer |

Important: the `admin_role_can` registry contains a duplicated `backup.manage` key with the same SA-only value; this is harmless at runtime but should be cleaned in a separate reviewed code change, not silently changed in this documentation PR. The route matrix is based on source guards and action-level checks, not sidebar visibility.

### Proposed Tracker permission decision

No new `development.*` permission is registered. Proposed view/create/update/approve/download permissions remain **UNAPPROVED / DEFAULT DENY**. Do not infer that a role's existing `community.verify` or `evidence.view` grant authorizes Tracker feature approval or release approval. Production/security approvals require independent actor checks and explicit new permission approval.
