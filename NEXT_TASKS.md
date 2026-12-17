# Next Tasks

Updated: 2026-12-15  
Baseline: `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## P0 — Confirm Preflight diagnosis
- [x] Confirm latest authenticated Production Preflight report: 3/4 checks ready; DB connection, 11 required base tables and `community_localities` exist; failure at `canonical locality schema`, reference `3d884d4a2e92`; no database changes.
- [x] Merge/deploy PR #27's single-query base-schema diagnostic; Production progressed beyond the initial schema stage.
- [ ] Complete CI/review for the canonical-locality diagnostic refinement, deploy safely, then capture a fresh exact failure stage/reference.
- [ ] If approved private hosting logs are available, correlate the new reference without exposing credentials or database names.

## P0 — Backup and migration safety
- [ ] Specify actual backup archive format, encryption-at-rest, checksum manifest and retention policy.
- [ ] Implement/verify backup creation and isolated restore in a non-production test environment.
- [ ] Keep Migration 029/030/031 gate disabled until evidence and explicit approval are recorded.
- [ ] Do not run migrations 029–033 against Production without separate approval.

## P1 — Admin assurance
- [ ] Add authenticated CRUD and granular RBAC integration tests using disposable CI database/users.
- [ ] Verify CSRF/session and upload protections for each Admin module.
- [ ] Add audit-log and finance integrity regression cases.

## P1 — Bangladesh locality registry
- [ ] Build a documented source/coverage/license matrix.
- [ ] Validate candidate datasets and hierarchical parent links.
- [ ] Stage only; no canonical Production import until review and approval.

## P2 — Public website and dashboard
- [ ] Perform mobile-first UX/accessibility review of homepage and key public journeys.
- [ ] Produce a small preview milestone before substantial visual changes.
- [ ] Improve bilingual content and Admin content-management workflows.

## P2 — Automation
- [ ] Make PageSpeed audit status explicit when API key is missing and document secret setup without exposing it.
- [ ] Keep scheduled health, SEO and GeoIP updater workflows monitored.
- [ ] Add authenticated acceptance workflow in a disposable environment.

## Guardrails
- No secrets in Git.
- No direct Production DB mutation, migration, import or destructive operation without explicit approval.
- Do not describe a route smoke test as proof of complete application readiness.


## P0 — Current Production Preflight (2026-12-15)
- [x] Confirm latest operator report: 3/4 checks ready; DB connection, 11 required base tables and `community_localities` exist; failure at `canonical locality schema`, reference `3d884d4a2e92`; no DB changes.
- [x] Merge/deploy PR #27's consolidated base-schema inventory; Production retest advanced beyond the initial schema stage.
- [ ] Complete CI/review for the canonical-locality diagnostic refinement, deploy only after required checks pass, then capture a fresh exact failure stage/reference.
- [ ] Determine hosting-side exception through approved private logs if available; do not request credentials or expose DB names.
- [ ] Verify final HostNin deployment result for main commit `1a691d1`.
- [ ] Resolve PR #28 smoke-test retry/logging improvement through CI and review; keep HTTP 200 assertion strict.
- [ ] Resolve PR #25 documentation PR or supersede it with the consolidated documentation update.
- [ ] Keep Migration 029–033 disabled/unapplied until separate approval and independently verified backup/restore evidence.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.


## 2026-12-17 — Tracker 2.0 next actions

- [ ] Review and approve conceptual ERD and schema reuse matrix.
- [ ] Approve 24-page route/action/role permission matrix; proposed permissions are not registered.
- [ ] Approve lifecycle transition, approval and evidence freshness policies.
- [ ] Run responsive browser QA only after an approved staging URL is configured; current CI browser steps are skipped.
- [ ] Reconcile full migration inventory and obtain approved authenticated read-only Production preflight.
- [ ] Obtain approved HostNin/nginx/WAF logs to investigate SEO 403.
- [ ] Complete security and acceptance matrix review before Phase 2.
- [ ] Keep PR #63 and #64 unmerged until independent review/approval.
- [ ] No Production DB writes, migrations or imports without separate explicit approval.


## 2026-12-17 — Development Tracker 2.0 Continuation 07

- Verified main remains `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- PR #63: Open/Draft/Not merged; head `bf2c06a41fac19a49a6fc70a7c927359dc8180cf`; PHP workflow run `50095225799` success (26/26 jobs).
- PR #64: Open/Draft/Not merged; head `19b36cb9eb4f4e3e0c4f06928bf71e32abde5711`; PHP workflow run `50096614897` success (26/26 jobs). Actual responsive browser execution steps were skipped because no approved staging URL was configured; browser acceptance remains NOT RUN.
- PR #65: Open/Draft/Not merged; base is the Phase 1 architecture branch at `19b36cb9eb4f4e3e0c4f06928bf71e32abde5711`; its latest head is recorded in the PR itself. The PR changes 12 files. No PR or push workflow run exists for the head. The current `.github/workflows/php-lint.yml` limits pull_request and push triggers to `main`, explaining why this stacked PR does not trigger it. CI is NOT RUN / NOT VERIFIED.
- The 24 Tracker entries are logical modules, not 24 existing PHP routes. Source review identified the actual existing route and permission boundaries; the remaining dedicated Tracker routes are planned and do not yet exist. New `development.*` permissions remain unregistered/default-deny.
- Conceptual ERD and reuse matrix were qualified: polymorphic audit/evidence/issue references are logical links, not approved physical foreign keys. Exact PK/FK types and Production schema inventory remain unverified.
- Lifecycle edge cases, independent approval, evidence expiry/supersession, threat mitigations and additional acceptance cases were documented. These remain proposed controls until implemented and tested.
- No application code, SQL migration, permission registry, Production database, deployment configuration or secret was changed. PRs #63/#64/#65 remain unmerged.
- Production deployment evidence still applies only to the previously verified main SHA. SEO HTTP 403 remains unresolved pending approved HostNin/nginx/WAF logs. Authenticated read-only Production DB inventory remains blocked pending an approved channel.


## 2026-12-17 — Development Tracker 2.0 Continuation 08

- Main remains `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- PR #63: Open/Draft/Not merged; head `bf2c06a41fac19a49a6fc70a7c927359dc8180cf`; prior workflow run `50095225799` passed 26/26.
- PR #64: Open/Draft/Not merged; head `19b36cb9eb4f4e3e0c4f06928bf71e32abde5711`; prior workflow run `50096614897` passed 26/26; actual browser execution was skipped, so browser acceptance is NOT RUN.
- PR #65: Open/Draft/Not merged, stacked on the Phase 1 architecture branch; 12 changed files. No `pull_request` or `push` workflow run exists. The main PHP workflow has a read-only `workflow_dispatch` trigger; manual dispatch on the exact PR #65 branch is documented but has not been executed. CI remains NOT RUN / NOT VERIFIED.
- Repository-source relationships in migrations 007, 013–016, 019, 028, 030 and 032–033 were reviewed. Migrations 029/031 extend existing locality semantics. This does not prove Production migration application.
- ERD direct links to audit, backup and migration ledger were removed; conceptual polymorphic references are explicitly non-FK pending design approval.
- Five-role route/action permission matrix is documented from central RBAC and actual PHP guards. New `development.*` permissions remain unregistered/default-deny.
- No application code, SQL migration, Production DB, permission registry, merge or deployment changed.
- Production DB inventory, authenticated browser acceptance, and SEO 403 log diagnosis remain blocked by missing approved external evidence.
