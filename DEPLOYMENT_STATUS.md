# Deployment Status

**Last verified:** 2026-12-15  
**Production URL:** https://madokmuktofoundation.com/  
**Branch:** `main`  
**Commit:** `d0fc966414b0309f39c8676b9c3850a3b85c5121`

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


## Latest authoritative deployment — 2026-12-15

- **Production branch/commit:** `main` / `1e5b3941948fdf500b2b27be16ed61a7d49690a7`.
- **HostNin automatic FTP deployment:** [49529147497](https://github.com/mssuf/madokmukto/actions/runs/49529147497) — success.
- **PHP syntax/integration:** [49529148338](https://github.com/mssuf/madokmukto/actions/runs/49529148338) — success.
- **Production availability/security smoke:** [49529399402](https://github.com/mssuf/madokmukto/actions/runs/49529399402) — success.
- **Scheduled SEO audit:** [49529399584](https://github.com/mssuf/madokmukto/actions/runs/49529399584) — in progress at the time of this update; no final outcome claimed.
- Responsive browser QA was skipped because no approved staging URL was configured. Production smoke is route/transport evidence only, not authenticated Admin acceptance.
- PR #29 is deployed. The earlier Production Preflight report (3/4 checks, failure at `canonical locality schema`, reference `3d884d4a2e92`) predates this deployment. A fresh authenticated Preflight run is needed.
- No Production database migration, import, backup/restore or data mutation was performed.


## Latest Production Preflight — 2026-12-15

- New operator report after PR #29 deployment: 4/5 checks ready; connection, initial schema, canonical locality table and migration tracking (32 records) are ready.
- Preflight completion fails at `migration tracking schema`, reference `e5ab85a53fab`. No database changes were made.
- PR #31 contains the next read-only diagnostic refinement and is not yet merged/deployed. Do not rerun Preflight until it is deployed.
- Production migration state and backup/restore evidence remain unverified.


## 2026-12-15 — Deployment queue after PR #31

- Current main commit: `d0fc966414b0309f39c8676b9c3850a3b85c5121`.
- HostNin automatic FTP deployment run `49532455126`: queued at the time of this update.
- Main PHP syntax/integration run `49532455249`: queued at the time of this update.
- Do not claim Production contains PR #31 until the HostNin run succeeds. After deployment, run/verify Production smoke and then request a new authenticated Database Preflight.


## 2026-12-15 — Latest deployment queue after PR #32

- Current main commit: `993dbe8843830d027be875a901b7359f8a1434e8`.
- HostNin deployment run `49532676085`, PHP/integration run `49532676090`, and Production smoke run `49532676161` were pending at the time of this update.
- PR #31's earlier HostNin deployment run `49532455126` succeeded for commit `d0fc966`; the later PR #32 commit updates the smoke workflow.


## Production deployment verified — 2026-12-15 (supersedes queued status above)

- PR #31 main commit `d0fc966414b0309f39c8676b9c3850a3b85c5121`: HostNin deployment [49532455126](https://github.com/mssuf/madokmukto/actions/runs/49532455126) succeeded; PHP/integration [49532455249](https://github.com/mssuf/madokmukto/actions/runs/49532455249) passed.
- PR #32 main commit `993dbe8843830d027be875a901b7359f8a1434e8`: HostNin deployment [49532676085](https://github.com/mssuf/madokmukto/actions/runs/49532676085) succeeded; Production smoke [49532676161](https://github.com/mssuf/madokmukto/actions/runs/49532676161) passed.
- The migration-tracking diagnostics are now deployed. Request a new authenticated Preflight result before further diagnosis.
