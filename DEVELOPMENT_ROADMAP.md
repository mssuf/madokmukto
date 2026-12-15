# Development Roadmap

**Baseline:** main commit `d0fc966414b0309f39c8676b9c3850a3b85c5121` (2026-12-15).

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


## 2026-12-15 — Verified continuation after PR #29

- PR #29 is merged and deployed at main commit `1e5b3941948fdf500b2b27be16ed61a7d49690a7`; HostNin deployment [49529147497](https://github.com/mssuf/madokmukto/actions/runs/49529147497) succeeded.
- PHP syntax/integration workflow [49529148338](https://github.com/mssuf/madokmukto/actions/runs/49529148338) and Production smoke [49529399402](https://github.com/mssuf/madokmukto/actions/runs/49529399402) succeeded.
- Immediate next step: obtain a fresh authenticated Production Preflight report after this deployment. The earlier 3/4 report predates PR #29 and cannot identify the new granular failure stage.
- Do not run migrations 029–033. Keep the high-risk gate disabled until real encrypted backup archive, checksum and isolated restore evidence exist and separate explicit approval is recorded.
- PR #28 remains open; verify the current head review and all required checks before merge.
- Responsive browser QA remains an evidence gap until a safe staging URL is configured and the actual browser step executes; a skipped step is not a pass.
- SEO audit run [49529399584](https://github.com/mssuf/madokmukto/actions/runs/49529399584) was still running at documentation time.


## 2026-12-15 — Migration tracking Preflight follow-up

- New Production report: 4/5 checks ready; migration tracking shows 32 version records, but Preflight completion fails at `migration tracking schema`, reference `e5ab85a53fab`.
- PR #31 splits migration tracking table existence, columns metadata, version-record retrieval, normalization, readiness, detail and append into granular read-only stages.
- After CI/review/merge/deployment, obtain a new authenticated Preflight report and use the exact isolated stage/reference to continue diagnosis.
- No Production migration, import, or data change is authorized by this diagnostic work.


## 2026-12-15 — Latest execution state

- PR #31 merged as `d0fc966414b0309f39c8676b9c3850a3b85c5121`, adding 15 granular read-only migration-tracking Preflight stages. CI passed; automated Code Review reported no major issues. Automated security-review setup failed, so manual static review was completed.
- Wait for HostNin deployment and main PHP workflow, then request a new Production Preflight report with ready count, exact stage and reference.
- PR #32 updates the Production smoke workflow to fail on curl transfer errors even when the last HTTP status is 200. Its 26-job workflow passed; review remains pending.
- Preserve all migration and backup safeguards.


## 2026-12-15 — Production smoke workflow hardening

- PR #32 merged as `993dbe8843830d027be875a901b7359f8a1434e8`; curl's nonzero transfer status is now independently enforced, even if HTTP reports 200.
- CI passed 26/26 jobs and Code Review found no major issues. PR #28 was closed as superseded.
- Verify HostNin deployment, main PHP workflow and Production smoke before considering this workflow update released.


## 2026-12-15 — Deployment verification complete

- PR #31 deployed successfully (HostNin [49532455126](https://github.com/mssuf/madokmukto/actions/runs/49532455126)); main PHP/integration [49532455249](https://github.com/mssuf/madokmukto/actions/runs/49532455249) passed.
- PR #32 deployed successfully (HostNin [49532676085](https://github.com/mssuf/madokmukto/actions/runs/49532676085)); Production smoke [49532676161](https://github.com/mssuf/madokmukto/actions/runs/49532676161) passed.
- Next P0 action: run a fresh authenticated Production Database Preflight and continue from the exact stage/reference. No migration is authorized.
