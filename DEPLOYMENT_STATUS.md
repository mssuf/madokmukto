# Deployment Status

**Last verified:** 2026-12-15  
**Production URL:** https://madokmuktofoundation.com/  
**Branch:** `main`  
**Commit:** `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## Latest deployment

- HostNin automatic FTP deployment run: [49523658672](https://github.com/mssuf/madokmukto/actions/runs/49523658672) — **success** for documentation merge commit `9d4501c`.
- PHP syntax check run: [49523658813](https://github.com/mssuf/madokmukto/actions/runs/49523658813) — **success**.
- Production availability/security smoke test: [49523865617](https://github.com/mssuf/madokmukto/actions/runs/49523865617) — **success**.
- Scheduled SEO health audit: [49523865516](https://github.com/mssuf/madokmukto/actions/runs/49523865516) — **workflow success**; no PageSpeed score is claimed without its API key.


- HostNin automatic FTP deployment run: [49521633458](https://github.com/mssuf/madokmukto/actions/runs/49521633458) — **success**.
- PHP syntax check run: [49521633591](https://github.com/mssuf/madokmukto/actions/runs/49521633591) — **success**.
- Production availability/security smoke test: [49521882316](https://github.com/mssuf/madokmukto/actions/runs/49521882316) — **success**.
- Scheduled SEO health audit: [49521882528](https://github.com/mssuf/madokmukto/actions/runs/49521882528) — **workflow success**.

## Smoke test evidence

- Homepage HTTP 200.
- Admin login page HTTP 200.
- Unauthenticated Analytics route HTTP 302.
- Contact, Join, Donate, Privacy, Terms and Sitemap routes HTTP 200.
- GeoIP private artifact, sticky header assets, selected Admin authentication behavior, sitemap and robots checks passed.

## Not covered by this deployment evidence

- Authenticated Admin CRUD or role-specific workflows.
- Actual Production database migration state or data integrity.
- Real backup archive and restore.
- Google PageSpeed scores: API key was absent, so mobile audit reported `needs_api_key`.

## Rollback / safety

Use the approved HostNin deployment workflow and repository history for code rollback planning. Do not roll back or alter Production database state automatically. Database migration and recovery operations require a separate verified backup and explicit approval.


## 2026-12-15 — Latest deployment and health evidence

- Current main commit at last repository inspection: `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` (includes PR #27 and PR #26).
- PR #27 deployment for `7e1251b`: HostNin automatic FTP run `49527063818` succeeded; PHP syntax/integration run `49527063868` succeeded.
- An earlier Production smoke run `49527187617` failed on a transient homepage HTTP 401. The subsequent smoke run `49527446029` for the later main commit succeeded. The hosting-side cause of the earlier 401 remains unknown; no authentication bypass was made.
- HostNin deployment run `49527234128` for `1a691d1` succeeded; PHP syntax/integration run `49527234005` and subsequent Production smoke run `49527446029` also succeeded.
- Latest operator Preflight report: 3/4 ready; failure at `canonical locality schema`, reference `3d884d4a2e92`; no database changes.
- PR #28 is open and proposes robust retry handling for transient HTTP errors while retaining strict HTTP 200 checks and safer log output. Not merged/deployed.
- No Production database migration, import, or data mutation was performed.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.


## 2026-12-17 — Tracker 2.0 deployment evidence boundary

- Main remains `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- Previously verified HostNin deployment run `50088974462` and Production smoke run `50089173094` relate to that main baseline.
- PR #63 and #64 are not merged, so their documentation commits are not Production deployed.
- Phase 1 CI run `50096614897` passed 26 jobs; actual responsive browser steps were skipped.
- No deployment was triggered by this continuation. SEO HTTP 403 remains unresolved; Production DB state remains unverified.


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
