# Development Tracker 2.0 — Phase 0 Existing-System Audit

**Audit date:** 2026-12-17  
**Repository:** https://github.com/mssuf/madokmukto  
**Audited branch:** `main`  
**Audited commit:** `bf7ab215058b40908d2b0bef0688f8ec47e81f41`  
**Audit status:** IN PROGRESS — this report records verified repository evidence and open questions; it is not a production-readiness certification.

## 1. Executive summary

The repository already contains a production-oriented PHP 7.0/MySQL application, a role-gated Development Progress Dashboard, several development-issue support tables, central Admin permissions, PHP/contract CI, HostNin FTPS deployment, and production availability/security smoke checks.

The current Development Progress Dashboard is an evidence register embedded in `admin/development-progress.php`; it is not yet a fully database-backed project management system and its registry is manually maintained. Therefore Tracker 2.0 should extend the existing route and permission model rather than replace them.

No production database or application data was changed during this audit.

## 2. Verified repository baseline

- `main` points to `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- The commit is the squash merge for PR #62, "Enhance Admin Development Tracker verification and filters".
- The latest checked production availability/security smoke workflow run is `50089173094`, completed with conclusion `success` for the same commit.
- The repository tree contains migrations 002–033, including development-issue history/evidence, audit-log integrity, backup metadata, locality hierarchy/import preview, BBS/BGISP geocodes, visitor attribution and approximate locations.
- `database/schema.sql` uses InnoDB and `utf8mb4_unicode_ci`; it defines core `admin_users` and `audit_logs` tables.
- Deployment workflow `.github/workflows/hostnin-auto-pull.yml` sets up PHP 7.0, runs syntax and contract gates, checks FTPS secrets without printing them, deploys via FTPS, and runs public-site/Admin-login HTTP checks.
- `.github/workflows/php-lint.yml` runs PHP 7.0 syntax checks and a broad set of contract/integration tests.

## 3. Current Tracker implementation

### Existing route and access control

- Route: `admin/development-progress.php`
- Required permission: `development.progress.view`
- Central policy: `includes/admin_auth.php`
- Current grant: `super_admin` and `admin` only.
- Sidebar label: `ওয়েবসাইট উন্নয়ন অগ্রগতি` in `includes/admin_layout.php`.
- Contract coverage: `tests/admin-development-progress-contract.sh`, `tests/admin-permission-contract.php`, and `tests/admin-route-authorization-contract.php`.

### Existing functionality evidenced in source

- Evidence-based release/deliverable register.
- Separate states including verified, CI-tested and deployed.
- Search across feature/description/evidence.
- Status and module filters, reset and result count.
- Next-priority panel and responsive styling.
- Explicit distinction between deployment and production acceptance.

### Current architectural limitation

The deliverable registry is authored in PHP. It is not a transactional database-backed module/feature/task repository and is not a live GitHub/HostNin API feed. Tracker 2.0 must preserve this page as the entry point while migrating to persisted records through reviewed, staged increments.

## 4. Existing database objects and reuse candidates

Verified from source:

- `admin_users`: Admin identity and role.
- `audit_logs`: existing audit event storage.
- `audit_log_chain` and `audit_chain_state`: audit integrity metadata in base schema.
- `development_issue_status_history` (migration 013).
- `development_issue_progress_updates` (migration 014).
- `development_issue_inspections` (migration 015).
- `development_issue_evidence` (migration 016).
- `backup_operations` and `backup_restore_tests` (migration 028).

Important caveat: migrations 013–016 declare foreign keys to `development_issues(id)`, but the inspected base schema and visible migration file list did not expose a creation statement for `development_issues`. The repository-wide code-search connector returned no matching excerpts. This is an unresolved schema provenance question, not proof that the table is absent in Production. Before designing foreign keys or applying any migration, inspect all schema sources and obtain a read-only authenticated schema inventory from an approved environment.

Migration 028 explicitly stores operator-entered backup metadata; it does not itself create, copy, encrypt, download or restore archive files. A recorded backup row is not proof of a real recoverable backup.

## 5. Admin authorization findings

- Central RBAC is implemented by `admin_role_can()` and `admin_require_permission()`.
- Unknown roles and permissions are denied by default.
- Existing dashboard permission is narrowly granted to `super_admin` and `admin`.
- Permission contract covers allow/deny cases for all five existing roles.
- Route authorization tests explicitly state that source-level contracts do not replace authenticated runtime and object-level authorization tests.

Architecture decision: Tracker 2.0 should introduce granular permissions by capability (view, manage, approve, integrate, deploy, security, backup, settings) and enforce them server-side on every route/action. Sidebar visibility is not a security boundary. Role mapping must be reviewed against existing duties before implementation.

## 6. Automation and deployment findings

### Existing

- PHP 7.0 syntax CI.
- Admin security/layout/route/permission and many module contract checks.
- HostNin automatic FTPS deployment on push to `main`.
- Post-deployment public homepage and Admin login availability checks.
- Production availability/security smoke workflow.
- SEO and other scheduled/specialist workflows are present in the repository.

### Limitations

- Public HTTP smoke tests do not prove authenticated Admin CRUD or all role boundaries.
- A successful deploy workflow does not by itself prove each feature is accepted in Production.
- Current Tracker source says it is not a live GitHub/HostNin API feed.
- Production DB migration state is not established by the inspected GitHub workflow evidence.
- No production credentials or secret values were inspected or exposed.

## 7. Existing operational constraints that Tracker must surface

The repository's `PROJECT_AUDIT_REPORT.md`, `PROJECT_STATUS.md`, `DEVELOPMENT_ROADMAP.md`, and `NEXT_TASKS.md` contain older audit snapshots and operational cautions. Some recorded baseline SHAs/dates are older than the currently verified main commit. They must be reconciled in a later documentation update, not silently treated as current.

The repository records that:
- Migrations 029–033 must not be assumed applied to Production.
- High-risk locality migrations require independently verified encrypted backup, checksum, isolated restore proof and explicit approval.
- Backup Operations metadata is not archive/restore proof.
- Full authenticated Admin acceptance, complete locality dataset, live database state, and several other production capabilities remain unverified in the audit snapshots.
- PageSpeed scores are unavailable when the required API credential is not configured.

These statements require fresh operator/runtime evidence before they can be marked resolved.

## 8. Phase 0 gap register

| ID | Gap / question | Priority | Required evidence |
|---|---|---|---|
| P0-01 | Establish authoritative origin and lifecycle of `development_issues` referenced by migrations 013–016 | Critical | Full schema/migration search plus read-only schema inventory |
| P0-02 | Reconcile stale project status/roadmap/next-task baselines with current main | High | Current commit and workflow evidence |
| P0-03 | Determine current Production migration state without writing | Critical | Authenticated read-only preflight/schema inventory |
| P0-04 | Verify authenticated Admin runtime coverage and object-level authorization gaps | High | Isolated DB/user runtime test matrix |
| P0-05 | Define a normalized Tracker data model without duplicating issue/evidence/audit entities | High | ERD and table reuse matrix |
| P0-06 | Define source freshness, polling, rate-limit and failure behavior for GitHub/Actions/deployment integrations | High | Integration design and failure-mode tests |
| P0-07 | Separate deploy evidence from authenticated feature acceptance | High | Acceptance evidence contract |

## 9. Initial architecture decisions

1. Preserve `/admin/development-progress.php` as the existing dashboard route.
2. Reuse central Admin layout and RBAC; do not hard-code role checks in each new page.
3. Reuse `admin_users` and `audit_logs` where semantics fit.
4. Do not assume the existing development-issue tables are the Tracker's canonical Feature/Task model until their parent schema and current consumers are verified.
5. Keep external source observations (GitHub commits, PRs, workflow runs, deployment runs) separate from human-approved project status.
6. Store immutable evidence references and source timestamps; never store credentials or raw secret payloads.
7. Production completion is counted only for records with explicit production acceptance evidence.
8. Design database changes for PHP 7.0/MySQL compatibility and safe migration rollback, but do not run them in Production without separate approval and backup/restore proof.

## 10. Phase 0 exit criteria

Phase 0 is complete only when:
- all schema/migration origins relevant to existing development issues are traced;
- current Admin permissions/routes and runtime-test gaps are documented;
- integration workflow triggers, outputs and limitations are mapped;
- stale project documentation is reconciled against current verified evidence;
- the gap register is reviewed and Phase 1 inputs are stable.



## 12. Additional schema and workflow trace (2026-12-17)

### Development issue parent table traced

The parent table was located in `database/migrations/007_community_welfare.sql`. It creates `development_issues` with issue reference, locality relation, category, description, location coordinates, priority, workflow status, public-summary flag, reporter/reviewer references and timestamps. Therefore migrations 013–016 are not orphaned in the repository: migration 007 is their parent schema source. The earlier concern in Section 4 is resolved at repository-source level; Production application of migration 007 and dependent migrations remains unverified.

### Database update execution conventions

`admin/database-update.php`:
- Requires authenticated Admin and `database.manage` (super_admin-only in central RBAC).
- Uses a fixed allowlist of migrations 002–033 and expected table inventories.
- Uses `schema_migrations` for applied-version records.
- Performs initial-table and locality readiness checks before migration writes.
- Holds locality migrations 029–031 behind a private hosting config gate, disabled unless explicitly enabled.
- Verifies required tables and locality schema details rather than treating a migration ledger entry alone as sufficient.
- Requires CSRF verification for POST.
  
This page is a sensitive execution surface. Tracker 2.0 should initially monitor migration/preflight evidence read-only and must not duplicate or bypass the existing migration runner. Any future migration integration should be observational unless a separately approved operator workflow is designed.

### Database connection and security conventions

`includes/db.php` loads credentials only from private `config/config.php`, validates required connection settings, uses PDO exception mode, associative fetch mode, native prepares and non-persistent connections. The private configuration is excluded from FTPS deployment.

Central Admin auth provides CSRF token generation/verification, role checks, login enforcement, PDO access and a required audit writer with hash-chain support when migration 019 is installed.

### Latest workflow status details

For the audited main commit:
- HostNin automatic FTP deployment run `50088974462`: completed successfully; all listed deployment gates, FTPS upload and public homepage/Admin-login verification steps succeeded.
- PHP syntax check run `50088974705`: completed successfully.
- Production availability/security smoke run `50089173094`: completed successfully.
- Scheduled SEO audit run `50089172869`: overall conclusion `failure`. Its static SEO contract step succeeded, but the live technical SEO audit step failed. The PageSpeed job itself completed successfully; this does not establish that Lighthouse scores were generated or that live SEO audit passed. The failure requires separate diagnosis and must remain visible in Tracker as a failed automation result until retested.


## 13. Next actions

1. Continue read-only repository inspection for the `development_issues` parent table and migration runner.
2. Inspect Admin route registry, database connection/migration execution conventions, audit helper and CSRF contracts.
3. Map every existing relevant table to proposed Tracker entities.
4. Produce the Phase 0 final report and Phase 1 Technical Specification/ERD.
5. Keep all Production DB operations out of scope until separately approved.

**Current phase status:** IN PROGRESS.  
**Production database changes:** None.  
**Production readiness certification:** Not issued.


## 13. Continuation audit evidence (2026-12-17)

### PR #63 and CI verification

- PR #63 remains **open / draft / not merged** and targets `main`.
- PR head: `625fa2beced6c15289142db5adf4d0fcb68cef0e`; base: `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- Workflow run `50094270602` (PHP syntax check) completed with conclusion **success**.
- All 26 reported check runs completed successfully. This includes PHP 7.0 syntax, isolated MySQL migration replay, multiple authenticated HTTP/MySQL module runtime jobs, audit integrity runtime, and read-only Production responsive browser QA.
- These jobs prove the checks executed in their configured CI/test environments. They do not establish the live Production database migration ledger or prove every real Production Admin role/object-level workflow.

### Admin routes, authorization, CSRF and audit coverage

- Repository tree at the audited main SHA contains the Admin routes and shared security modules; the shared sidebar route contract verifies that its registered destinations exist and that dashboard shortcuts resolve.
- `tests/admin-route-authorization-contract.php` enumerates source-level authorization expectations for the existing Admin routes, including role-gated community, finance, donation, notification, backup, settings, audit, and user-management actions. It also checks login/session rotation and POST-only CSRF-protected logout.
- `tests/admin-security-contract.sh` checks CSRF, POST/redirect patterns, transactions and required audit writes across selected content, member, volunteer, campaign, finance and settings surfaces.
- Central `includes/admin_auth.php` sets Admin noindex/no-store headers, cookie-only strict sessions, session ID rotation at login, account/role revalidation on protected requests, default-deny permission checks, CSRF token verification and a required audit writer. When migration 019 is present, the audit writer links persisted audit rows through the hash-chain tables.
- Important limitation: source contracts are not exhaustive runtime proof. Object-level access, role-by-role CRUD, concurrent/session edge cases and every sensitive download/action still require an explicit isolated acceptance matrix. The current CI does provide several module-specific authenticated HTTP/MySQL tests, but not a complete role × route × action matrix.

### GitHub Actions and HostNin workflow map

- `.github/workflows/php-lint.yml`: pull-request, push-to-main and manual triggers; PHP 7.0 syntax plus contract/integration tests. This is a CI gate, not a deployment.
- `.github/workflows/hostnin-auto-pull.yml`: push-to-main and manual triggers; serial production deployment; PHP 7.0 syntax and security/layout/dashboard/module contracts; checks required FTPS secrets without printing them; uploads with FTPS; excludes private config, environment files, storage, logs, uploads, Git metadata and workflow files; avoids destructive clean-slate behavior; then checks public routes and Admin login. Its own final message explicitly says authenticated Admin module verification is separate.
- `.github/workflows/production-health.yml`: production availability/security smoke workflow exists; the previously verified run `50089173094` succeeded for the audited main SHA. Public smoke is not equivalent to authenticated module acceptance.
- `.github/workflows/seo-health.yml`: weekly schedule, manual dispatch, successful HostNin deployment workflow completion, and selected public SEO file/test pushes. It runs static SEO contracts and a serial live endpoint/sitemap audit; a separate PageSpeed Insights mobile job uploads an artifact. PageSpeed job success alone is not a numeric score and must not be presented as one.
- The HostNin deployment is an FTPS file upload from GitHub Actions; it does not execute database migrations. The workflow excludes private config and runtime/user data, and does not run destructive clean-slate synchronization. Database state must be checked separately through approved read-only diagnostics.

### Failed live SEO audit — exact observed failure

- Scheduled SEO workflow run `50089172869` completed **failure** for main SHA `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- Static SEO contracts and Bash syntax checks passed.
- PageSpeed Insights mobile job completed successfully, but its job success is not evidence of a score unless the uploaded report explicitly contains one.
- The live audit failed on its first request: homepage returned **HTTP 403**, curl exit 22; the only emitted response headers were `HTTP/2 403` and `server: nginx`.
- Because the script exits on the homepage failure, the later live robots, Admin redirect/noindex, sitemap and canonical checks did not run in this attempt.
- Current evidence does not identify whether the 403 was caused by shared-hosting access rules, edge filtering, request policy or another server-side condition. Do not infer the cause from the status alone. The next diagnostic should compare a controlled manual browser/curl request and HostNin/server-side access logs, without exposing private data or weakening access controls.

### Existing status documentation freshness

The following repository documents were fetched from the audit branch and their headers are older than the currently verified main baseline:
- `PROJECT_STATUS.md`: last verified 2026-12-15; main SHA `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`.
- `DEVELOPMENT_ROADMAP.md`: baseline `f61867e77d1c8664391717c665f6fd63deb98794` dated 2026-12-15.
- `DEPLOYMENT_STATUS.md`: last verified 2026-12-15; commit `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`.
- `NEXT_TASKS.md`: updated 2026-12-15; baseline `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`.
- `SECURITY_AUDIT.md` and `MASTER_CHANGELOG.md` also describe 2026-12-15 snapshots.
These files are stale relative to main commit `bf7ab215...`; their statements should be reconciled against current evidence during Phase 1 documentation work, rather than copied as current status.

### Updated Phase 0 gap register

| ID | Current disposition | Remaining evidence / action |
|---|---|---|
| P0-01 | **Resolved at repository-source level.** Parent `development_issues` is in migration 007; migrations 013–016 reference it with InnoDB/utf8mb4 foreign keys. | Production application of migrations remains unverified; retain P0-03. |
| P0-02 | **Confirmed open.** Project status, roadmap, deployment and next-task docs have older baselines. | Reconcile all status documents to one evidence-backed baseline in Phase 1. |
| P0-03 | **Blocked / not verified.** No approved authenticated read-only Production DB inventory was available in this audit. | Obtain a fresh read-only preflight/schema inventory; no writes or migrations. |
| P0-04 | **Partially evidenced.** Central RBAC, route source contracts and multiple isolated authenticated HTTP/MySQL tests exist. | Complete role × route × action and object-level acceptance matrix; do not claim full Production acceptance. |
| P0-05 | **Ready for Phase 1 design.** Existing issue, status history, progress, inspection, evidence, audit and backup entities are identified. | Produce reuse/ownership matrix and ERD before proposing any new table. |
| P0-06 | **Partially evidenced.** PHP CI, HostNin FTPS deploy, production smoke, SEO and PageSpeed workflows/triggers are mapped. | Design polling, freshness, API quotas, retries, failure states and source provenance. |
| P0-07 | **Design constraint established.** Deploy workflow explicitly separates deployment from authenticated Admin verification. | Define mandatory production acceptance evidence and status transition rules in Phase 1. |
| P0-08 | **Open.** Scheduled live SEO audit failed at homepage HTTP 403. | Diagnose using safe server/edge logs and controlled request comparison; no access-control weakening. |

### Phase 0 exit assessment

Repository-source inspection is now sufficiently developed to begin **Phase 1 architecture/specification in parallel with the explicitly blocked Production DB read-only verification**. Phase 0 must remain marked **IN PROGRESS / PARTIALLY BLOCKED** until P0-03 is either verified through an approved read-only evidence source or explicitly accepted as an external operational blocker. The SEO 403 remains a failed automation finding and must not be silently waived.

No application code, database schema, Production data, secrets or deployment configuration were changed by this continuation audit.


## 14. Continuation 03 — CI and live endpoint comparison (2026-12-17)

### Latest PR CI snapshot

- PR #63 remains open, draft and unmerged; base is still main `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- Latest audit branch head at this update: `9d18e28b5a49126cbd58958ade4565d8ecfb376a`.
- Workflow run `50094958434` remains active at the latest check snapshot.
- 26 check runs: **20 success, 6 in progress, 0 failed** at the time of this snapshot. The in-progress checks were News and Activities, Public Contact and Join, Organization Management, Backup Operations isolated integration, PHP syntax and Finance runtime.
- No merge is permitted while any required check is pending or running.

### Controlled comparison for SEO HTTP 403

- The production availability/security smoke job `50089173094`, for the same main SHA, completed successfully shortly before the scheduled SEO job.
- Its logs show homepage `/` returned HTTP 200 with baseline security headers, and public routes `/contact.php`, `/join.php`, `/donate.php`, `/privacy.php`, `/terms.php`, and `/sitemap.php` also returned HTTP 200.
- The SEO job `50089172869` then received HTTP 403 from nginx on its first homepage request, approximately seconds later.
- This establishes an inconsistent live response across two automated jobs in the same deployment window. It narrows the finding to an intermittent or request-context-dependent access/edge response; it does **not** identify the root cause. The SEO script does not retry HTTP 403, by design it retries only HTTP 429 and transient 5xx/transport failures.
- Both workflows run from GitHub-hosted runners and use curl; their request policies differ (the production smoke uses bounded retries, while the SEO homepage check stops on a 403). No server-side access log or HostNin edge diagnostic was available to determine the exact cause.
- Safe next step: correlate the two UTC request windows with HostNin/nginx/WAF access logs and compare request headers/rate policy. Do not bypass restrictions, add allowlists without operator approval, or alter robots/security rules to force a pass.

### Production database evidence boundary

- The source-level preflight route requires an authenticated Admin with `database.manage`; the central permission policy restricts this capability to the authorized high-privilege role.
- The route uses read-only PDO metadata queries for connection metadata, required-table inventory, locality schema and migration tracking. It does not provide an unauthenticated public endpoint for reading Production schema state.
- CI isolated MySQL tests and source inspection cannot prove which migrations are currently applied to the live HostNin database.
- No authenticated Production Admin session or approved private read-only database evidence was available to this audit. Accordingly, live Production migration inventory remains **BLOCKED / NOT VERIFIED**. Do not attempt to obtain it by exposing credentials, changing permissions, invoking a public diagnostic endpoint, or running migrations.

### Phase 0 exit decision

- **Repository inspection exit:** sufficient to proceed with Phase 1 architecture/specification, with the current code/schema/workflow inventory and known reuse candidates documented.
- **Production operational verification:** remains open and externally blocked by the absence of an approved authenticated read-only evidence channel.
- **SEO live automation:** remains an open failed finding pending safe HostNin/nginx/WAF log correlation.
- Therefore overall Phase 0 status remains **IN PROGRESS / PARTIALLY BLOCKED**, while Phase 1 may begin on a separate branch/PR without claiming Phase 0 Production acceptance.
