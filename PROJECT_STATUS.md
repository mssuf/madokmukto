# Madokmukto Foundation — Project Status

**Last verified:** 2026-12-15  
**Repository:** `mssuf/madokmukto`  
**Production:** https://madokmuktofoundation.com/  
**Default branch:** `main`  
**Verified main commit:** `d0fc966414b0309f39c8676b9c3850a3b85c5121`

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


## Authoritative continuation — 2026-12-15, after PR #29

- Current verified main commit: `1e5b3941948fdf500b2b27be16ed61a7d49690a7` (PR #29 merged).
- HostNin automatic FTP deployment for this commit: run [49529147497](https://github.com/mssuf/madokmukto/actions/runs/49529147497) — success.
- PHP syntax/integration workflow: run [49529148338](https://github.com/mssuf/madokmukto/actions/runs/49529148338) — success. The isolated integration suite and contract checks completed successfully; responsive browser execution was skipped because an approved staging URL was not configured.
- Production availability/security smoke: run [49529399402](https://github.com/mssuf/madokmukto/actions/runs/49529399402) — success.
- Scheduled SEO audit [49529399584](https://github.com/mssuf/madokmukto/actions/runs/49529399584) was still in progress at the time of this update; no result is claimed.
- PR #29's canonical-locality diagnostics are now deployed. The previous operator-supplied Preflight report (3/4 ready, failure at canonical locality schema, reference `3d884d4a2e92`) predates this deployment. A new authenticated Production Preflight result is required to identify the isolated failing stage.
- PR #28 remains open at head `83857b08fc0ebd5cdf5a2cf4293634a3a91a4593`; its PHP syntax workflow [49528923913](https://github.com/mssuf/madokmukto/actions/runs/49528923913) passed. Re-review and remaining required checks are not yet verified.
- No Production database migration, import, backup, restore, or data mutation was performed.


## New Production Preflight evidence — 2026-12-15

- After PR #29 deployment, the operator supplied a fresh authenticated report: 4/5 checks ready.
- Database connection, initial application schema (11 tables), canonical locality table and migration tracking (32 version records) display as ready.
- Preflight then fails at `migration tracking schema`, reference `e5ab85a53fab`. The page reports no database changes.
- The current migration-tracking block has a single broad failure stage around table metadata, column metadata, version-record SELECT/fetch and result rendering. PR #31 now separates these into 15 read-only diagnostic stages; not merged or deployed.
- The new report does not establish whether migrations 029–033 are applied or whether their schema prerequisites are satisfied.


## 2026-12-15 — Latest verified continuation after PR #31

- PR #31 merged as main commit `d0fc966414b0309f39c8676b9c3850a3b85c5121`. It isolates migration-tracking Preflight into 15 read-only stages.
- PR #31 Database Preflight Safety and PHP/integration workflows passed; Code Review returned no major issues. The separate automated security-review setup failed, so a manual read-only/security review was performed before merge.
- HostNin deployment run `49532455126` and main PHP workflow `49532455249` were queued at documentation time; Production deployment is not yet claimed.
- Latest operator Preflight before PR #31: 4/5 ready; 32 migration version records shown; failure at `migration tracking schema`, reference `e5ab85a53fab`. Obtain a fresh report only after the new deployment.
- PR #32 replaces the earlier PR #28 smoke-workflow proposal and preserves curl transfer exit status separately from HTTP status; its 26-job PHP/integration workflow passed, review pending.
- No Production DB migration, import, backup, restore or data mutation was performed.


## 2026-12-15 — Production smoke workflow hardening

- PR #32 merged as `993dbe8843830d027be875a901b7359f8a1434e8`; it preserves curl transfer exit status separately from HTTP status and retains strict HTTP 200/final-response-header checks.
- PR #32 PHP/integration CI: 26/26 jobs passed; Code Review completed with no major issues. PR #28 was closed as superseded.
- HostNin deployment run `49532676085`, main PHP workflow `49532676090`, and Production smoke run `49532676161` were pending at the time of this update.


## Production verification — 2026-12-15 (supersedes queued status above)

- PR #31 main commit `d0fc966414b0309f39c8676b9c3850a3b85c5121` deployed successfully via HostNin run [49532455126](https://github.com/mssuf/madokmukto/actions/runs/49532455126); main PHP/integration run [49532455249](https://github.com/mssuf/madokmukto/actions/runs/49532455249) passed.
- PR #32 main commit `993dbe8843830d027be875a901b7359f8a1434e8` deployed successfully via HostNin run [49532676085](https://github.com/mssuf/madokmukto/actions/runs/49532676085); Production smoke [49532676161](https://github.com/mssuf/madokmukto/actions/runs/49532676161) passed.
- Production now has the migration-tracking diagnostic stages from PR #31. A fresh authenticated Preflight report is still required to identify the next isolated stage.
