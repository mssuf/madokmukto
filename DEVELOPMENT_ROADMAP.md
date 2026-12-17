# Development Roadmap

**Baseline:** main commit `f61867e77d1c8664391717c665f6fd63deb98794` (2026-12-15).

## Priority 1 — Production database diagnostics and recovery safety
- Obtain a fresh authenticated Database Preflight result and identify the exact failing sub-stage after PR #22.
- Keep diagnostics read-only and avoid exposing database names, credentials or raw SQL exception details.
- Design and verify real backup archive creation, encryption, checksum validation and isolated restore evidence.
- Keep high-risk locality migrations disabled until backup/restore proof and explicit approval exist.

## Priority 2 — Admin security and operational assurance
- Exercise authenticated CRUD and role/permission boundaries in a disposable integration environment.
- Expand CSRF, session, upload, audit-log and authorization regression coverage.
- Separate public HTTP smoke checks from authenticated Admin acceptance tests.
- Add safe monitoring for application errors where hosting access permits; do not assume inaccessible server logs are available.

## Priority 3 — Bangladesh-wide locality data
- Establish a source register with publisher, dataset version, license, retrieval date, checksum and provenance.
- Compare official BGISP/BBS sources with candidate datasets; document coverage gaps and code-system differences.
- Import only into isolated staging/preview tables; detect duplicates and parent-child inconsistencies.
- Review and approve candidates before any canonical locality write.
- Do not label data complete or official without evidence.

## Priority 4 — Public Website and Admin experience
- Review homepage and key public journeys on mobile and desktop.
- Improve bilingual content architecture, accessibility, performance and content management.
- Expand Admin dashboard reporting and operational diagnostics without weakening permission checks.
- Preview meaningful UI milestones before broad visual changes.

## Priority 5 — Automation and quality
- Maintain PHP 7.0 syntax compatibility until the production runtime is deliberately upgraded.
- Keep deployment, smoke, SEO and GeoIP update workflows observable and failure-safe.
- Add reproducible integration and regression tests for each new module.
- Run PageSpeed/Lighthouse only when its API credential is configured; clearly mark skipped/unavailable scores.

## Release discipline
Every production change must pass applicable CI, be merged through reviewed PR, deploy through HostNin automation, and pass post-deploy smoke tests. Database changes remain a separate, explicitly approved operation.


## 2026-12-15 Preflight incident follow-up

The latest operator report identifies `initial application schema` (reference `12bf7a74a8ea`) after earlier connection diagnostics passed. Consolidate the eleven base-table metadata lookups into one read-only inventory query, isolate each subsequent processing stage, run CI contract/syntax checks, deploy through the approved workflow, and re-test Production. Do not run migrations or modify Production data during diagnosis.


## 2026-12-15 — Current Preflight follow-up

The latest operator-supplied authenticated Production report is 3/4 checks ready. Database connection, all 11 required base tables and the `community_localities` table are present. Preflight stops at `canonical locality schema` (reference `3d884d4a2e92`); no database changes were made. The next PR splits the canonical locality metadata query, execution, fetch, readiness evaluation, detail preparation and result append into independent diagnostic stages. Re-run Production Preflight after deployment; do not infer that Migration 029–033 is ready or applied from table existence alone.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.

 
## 2026-12-17 — Tracker 2.0 architecture review continuation

- PR #63 and PR #64 are both open Draft PRs; neither was merged.
- Phase 0 and Phase 1 CI each report 26/26 successful jobs. Phase 1 responsive browser test steps were skipped because no approved staging URL was configured; this remains an acceptance gap.
- Phase 1 architecture review identified a proposed ERD/schema reuse matrix, role/action permission map and lifecycle/evidence policy for review. No permission was registered and no schema was changed.
- Production DB and SEO 403 blockers remain open.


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
