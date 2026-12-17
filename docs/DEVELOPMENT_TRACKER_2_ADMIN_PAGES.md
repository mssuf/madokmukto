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
