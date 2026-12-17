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


## 2026-12-18 — Multi-tenant Phase 1C in review

- Verified current `main` remains `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- PR #68 (Phase 1A architecture) and PR #69 (Phase 1B Registry foundation) remain Draft/Open/Unmerged. Their latest CI runs passed. PR #68's responsive browser check was skipped because no approved staging URL was configured.
- Phase 1C branch adds an offline tenant schema package generator, tenant-local Admin actor reference migration planner, central-to-tenant non-secret actor synchronization, tenant PDO isolation manager and host-to-tenant runtime resolver.
- Phase 1C CI is designed to test PHP 7.0, package transformation, cross-tenant isolation and MySQL 5.7/8.0 migration recovery. Results remain pending until the workflow run completes.
- No Production DB connection, migration, data change, Admin RBAC change, hosting configuration change, merge or deployment was performed.
- HostNin's second database capacity and actual DNS/SSL/Document Root/FTP mappings remain unverified. No tenant is activated.


## 2026-12-18 — Phase 1C implementation and CI verified

- Phase 1C implementation is preserved on branch feat/multi-tenant-phase1c-actor-isolation; Draft PR #70 targets the Phase 1B branch (PR #69), which in turn depends on Phase 1A PR #68.
- Workflow run 50127569690 completed successfully: PHP 7.0 checks, package generation, SQLite tenant isolation and Admin authorization tests, full tenant schema import on disposable MySQL 5.7 and 8.0, actor FK conversion, partial recovery, replay, actor sync and guarded auth-table retirement.
- Source generator rewrites 36 FK references (the source inventory has 35 logical actor constraints because one gallery definition is represented in both base schema and migration sources) and preserves 28 tenant-internal FK references in the package.
- PR #68, #69 and #70 remain Draft/Open/Unmerged. Main remains bf7ab215058b40908d2b0bef0688f8ec47e81f41.
- No Production database connection/migration/data change, RBAC change, hosting configuration change, tenant activation, merge or deployment was performed.
- Production onboarding remains blocked pending live read-only schema evidence, HostNin second-database capacity, DNS/SSL/Document Root/FTP verification and isolated backup restore proof.


## Development Progress Dashboard update — 2026-12-18

- Admin Development Progress Dashboard source now includes Phase 1A Architecture, Phase 1B Website Registry, Phase 1C Tenant Isolation, Hosting Readiness and Development Tenant Activation with evidence-based status labels.
- The dashboard marks CI-tested work as CI-tested, not Production verified; Hosting readiness and tenant activation remain blocked.
- PHP 7.0 lint and the dashboard contract passed in PR workflow run 50127262439.
- This dashboard change is in Draft PR #70 only; it has not been deployed to Production.

 
## 2026-12-18 — Phase 1D hosting readiness preflight

- Current main commit search still reports bf7ab215058b40908d2b0bef0688f8ec47e81f41.
- PR #68, #69 and #70 were found Open and Draft; none was merged.
- Latest fetched Phase 1C pull_request workflow run 50127569690 completed successfully with all three jobs (PHP 7.0/package/isolation, disposable MySQL 8.0, disposable MySQL 5.7).
- Phase 1D branch feat/multi-tenant-phase1d-hosting-preflight adds the deployment target guard, read-only schema/FK inventory SQL, non-mutating bootstrap preview, readiness reports and Admin Dashboard status rows.
- HostNin evidence is not available in this session. Primary and onik Document Root values remain USER-SUPPLIED; DNS/SSL/FTP mapping and MySQL/database capacity remain NOT VERIFIED/BLOCKED.
- No actual Production backup archive/checksum/isolated restore proof was supplied; backup/restore remains BLOCKED.
- No Production database connection/migration/data change, RBAC change, hosting configuration change, database creation, marker insertion, tenant activation, deployment or PR merge occurred.
