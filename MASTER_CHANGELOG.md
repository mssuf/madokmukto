# Master Changelog

## 2026-12-15 — Production Preflight follow-up (in progress)

- Received a fresh authenticated Preflight failure at `initial application schema`, reference `12bf7a74a8ea`; the operator reported no database changes.
- Repository inspection found eleven sequential prepared table-existence lookups in the initial schema check. The planned fix consolidates this into one read-only `information_schema.tables` inventory query and isolates query, fetch, normalization, missing-table evaluation and result append stages.
- This is a diagnostic/resilience change, not a confirmed root-cause fix until Production Preflight is re-run.


## 2026-12-15 — Verified baseline

- Merged PR #22, splitting Production Database Preflight's connection-check rendering into evaluation, detail preparation and record append diagnostic stages.
- PHP syntax check passed for main commit `f61867e77d1c8664391717c665f6fd63deb98794`.
- HostNin automatic FTP deployment succeeded for that commit.
- Production availability/security smoke test succeeded: homepage HTTP 200, Admin login HTTP 200, unauthenticated Analytics HTTP 302, public routes HTTP 200, selected security headers/assets, sitemap and robots checks passed.
- Scheduled SEO health audit workflow completed successfully. Its Google PageSpeed mobile subtask completed in `needs_api_key` mode; no PageSpeed scores were generated.
- No Production database migration or data mutation was performed as part of this release.

## Previously verified capabilities (historical baseline)

- Local Bangladesh DB-IP Lite GeoIP pipeline and approximate visitor location reporting code.
- GeoIP private artifact HTTP access checks.
- Migration 032 visitor source schema and Migration 033 approximate location schema code.
- High-risk locality migration gate for migrations 029/030/031.
- Production preflight read-only diagnostics and migration tracking checks.

Historical code presence does not prove the corresponding Production database migrations have been applied.


## 2026-12-15 — Canonical locality Preflight diagnostics (in progress)

- PR #27 merged and deployed the consolidated read-only base-schema inventory. Production now confirms all 11 required application tables and `community_localities` exist.
- Latest operator report: 3/4 checks ready; failure at `canonical locality schema`, reference `3d884d4a2e92`; no database changes.
- Added a follow-up diagnostic change to isolate canonical locality metadata query, execution, result fetch, readiness evaluation, detail preparation and direct result append. Awaiting CI/review/deployment and a fresh Production retest.
- PR #26 merged to main for backup-coverage validation wording; no backup archive operation or database change was performed.
- PR #28 is open to improve retry handling and avoid response-body disclosure in Production smoke workflow logs; it is not yet merged.
- Production smoke workflow run `49527187617` failed on homepage HTTP 401. This is tracked separately from the Database Preflight exception; hosting-side cause is unknown.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.


## 2026-12-15 — PR #29 merged and deployed

- Merged PR #29, commit `1e5b3941948fdf500b2b27be16ed61a7d49690a7`, splitting canonical locality Preflight into independently identifiable read-only stages.
- HostNin deployment [49529147497](https://github.com/mssuf/madokmukto/actions/runs/49529147497): success.
- PHP syntax/integration workflow [49529148338](https://github.com/mssuf/madokmukto/actions/runs/49529148338): success.
- Production availability/security smoke [49529399402](https://github.com/mssuf/madokmukto/actions/runs/49529399402): success.
- Responsive browser test step was skipped because the workflow had no approved staging URL; this remains unverified.
- SEO audit [49529399584](https://github.com/mssuf/madokmukto/actions/runs/49529399584) was in progress at the time of this entry.
- PR #28 remains open at head `83857b08fc0ebd5cdf5a2cf4293634a3a91a4593`; PHP syntax workflow [49528923913](https://github.com/mssuf/madokmukto/actions/runs/49528923913) passed. Do not merge until current-head review and required CI are verified.
- No Production database operation was performed. A new authenticated Preflight report is still needed after deployment.


## 2026-12-15 — Migration tracking diagnostic refinement opened

- New operator Preflight report: 4/5 checks ready; 32 migration version records displayed; completion fails at `migration tracking schema`, reference `e5ab85a53fab`.
- Opened PR #31 to split migration tracking metadata queries, version record retrieval, normalization, evaluation, detail preparation and direct append into 15 explicit read-only diagnostic stages.
- PR #31 CI/review and deployment are pending. No Production DB writes or migrations performed.


## 2026-12-15 — PR #31 merged

- Merged PR #31 as `d0fc966414b0309f39c8676b9c3850a3b85c5121` to isolate migration tracking table, column, version-record, evaluation and result stages.
- Database Preflight Safety and 26-job PHP/integration workflow passed. Code Review reported no major issues; automated security-review setup failed, with manual static review completed before merge.
- HostNin deployment run `49532455126` and main PHP workflow `49532455249` were queued at this entry; deployment is pending verification.
- PR #32 contains the subsequent curl transfer-exit reliability fix; 26-job workflow passed, review pending.


## 2026-12-15 — PR #32 merged

- Merged PR #32 as `993dbe8843830d027be875a901b7359f8a1434e8`, preserving curl transfer exit status separately from the final HTTP status.
- Exact HTTP 200 and final-response-only security header checks remain mandatory; response bodies and raw curl diagnostics are not logged.
- PHP/integration CI passed 26/26 jobs; Code Review found no major issues. PR #28 was closed as superseded.
- HostNin deployment, main PHP workflow and Production smoke were pending at the time of this entry.


## 2026-12-15 — Production deployment verified for PR #31 and #32

- PR #31 deployed successfully via HostNin run `49532455126`; main PHP/integration run `49532455249` passed.
- PR #32 deployed successfully via HostNin run `49532676085`; Production availability/security smoke run `49532676161` passed.
- The new migration-tracking diagnostic stages are live. Await a fresh authenticated Preflight result; no Production DB mutation was performed.
