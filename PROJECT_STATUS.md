# Madokmukto Foundation — Project Status

**Last verified:** 2026-12-15  
**Repository:** `mssuf/madokmukto`  
**Production:** https://madokmuktofoundation.com/  
**Default branch:** `main`  
**Verified main commit:** `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## Current state

- PHP/MySQL foundation with UTF-8 support and modular public/admin areas.
- Public homepage, contact, volunteer join, donation information, privacy, terms and sitemap routes are responding in the latest production smoke test.
- Admin login route responds; unauthenticated protected Analytics route redirects to login.
- Local Bangladesh-only DB-IP Lite GeoIP lookup is designed to process the direct peer IP transiently and retain only coarse country/region/city labels. It does not trust forwarded IP headers and does not store raw visitor IPs in the analytics location table.
- GeoIP binary and version artifacts are blocked from direct public HTTP access.
- CI, PHP 7.0 syntax gate, HostNin FTP deployment, production smoke test and SEO workflow are enabled.

## Important operational limitations

- Production DB migrations 029–033 have **not** been confirmed applied. Do not assume schema changes are live.
- Migration 029/030/031 are protected by a server-side configuration gate. The gate is disabled by default; do not enable it without independently verified encrypted backup archive, SHA-256 evidence, isolated restore proof and explicit migration approval.
- Backup Operations metadata is not evidence that an actual backup archive exists or can be restored.
- Latest Production preflight (operator report) passes connection, all 11 base tables and `community_localities`; it stops at `canonical locality schema` (reference `3d884d4a2e92`). The earlier initial-schema failure has progressed after PR #27. A diagnostic PR now splits canonical-locality query/fetch/evaluation/append stages; root cause remains unconfirmed.
- The latest deployment smoke tests do not prove authenticated Admin CRUD, full RBAC, finance integrity, or database migration state.
- Google PageSpeed mobile workflow completed in needs_api_key mode; no Lighthouse scores were produced.

## Current production confidence

Public route availability and selected security/asset checks: **verified by automated smoke test**.  
Authenticated Admin workflows and live DB migration state: **not yet verified**.  
Nationwide village/mouza/ward dataset completeness: **not yet verified**.

## Working rules

Follow the repository's Master Development Command: inspect before changing, preserve working features, use PR-based changes, test before merge, deploy only through the approved GitHub Actions workflow, and never claim unverified production or database state.


## 2026-12-15 — Latest verified continuation

- Current main baseline: `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` (PR #27 and PR #26 merged).
- PR #27's Preflight diagnostic change passed all 26 PHP/integration jobs and the Database Preflight Safety workflow; HostNin FTP deployment for commit `7e1251b` succeeded.
- Latest authenticated Production Preflight report (operator supplied): 3/4 checks ready; database connection, 11-table initial application schema and `community_localities` table are ready. Completion fails at `canonical locality schema`, reference `3d884d4a2e92`. Operator confirms no database changes.
- PR #28 proposes retrying HTTP error responses in the Production smoke workflow and suppressing response-body output. It is not merged; its review/CI remain pending.
- Production smoke run `49527187617` failed because the homepage request returned HTTP 401. The hosting-side cause is not established. A subsequent main-branch deployment for `1a691d1` was still in progress at last verification.
- Current follow-up PR isolates canonical locality metadata query, execution, fetch, readiness evaluation, detail preparation and direct result append. This is diagnostic only; Production root cause remains unconfirmed.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.

 
## 2026-12-17 — Development Tracker 2.0 continuation 06

- Verified main baseline: `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- PR #63 remains Open/Draft/Not merged; Phase 0 workflow run `50095225799` has 26 successful jobs.
- PR #64 remains Open/Draft/Not merged; Phase 1 workflow run `50096614897` has 26 successful jobs.
- The responsive browser QA job was green but its actual Playwright install and browser test steps were skipped due to missing approved staging URL; do not claim browser acceptance.
- Phase 1 continuation review is being prepared separately; no code, database, deployment or Production state changed.
- Production DB inventory and SEO HTTP 403 remain blocked pending approved evidence.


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
