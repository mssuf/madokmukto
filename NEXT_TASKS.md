# Next Tasks

Updated: 2026-12-15  
aaseline: `d0fc966414b0309f39c8676b9c3850a3b85c5121`

## P0 — Confirm Preflight diagnosis
- [x] Confirm latest authenticated Production Preflight report: 3/4 checks ready; Da connection, 11 required base tables and `community_localities` exist; failure at `canonical locality schema`, reference `3d884d4a2e92`; no database changes.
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


## Current execution queue — verified 2026-12-15 after PR #29

### P0 — Fresh Production Preflight
- [x] Merge PR #29 canonical-locality diagnostic isolation.
- [x] Deploy main commit `1e5b3941948fdf500b2b27be16ed61a7d49690a7` via HostNin run [49529147497](https://github.com/mssuf/madokmukto/actions/runs/49529147497).
- [x] Verify PHP syntax/integration [49529148338](https://github.com/mssuf/madokmukto/actions/runs/49529148338) and Production smoke [49529399402](https://github.com/mssuf/madokmukto/actions/runs/49529399402).
- [ ] Re-run authenticated `/admin/database-preflight.php` on the deployed site; report only ready count, exact failing stage and reference ID.
- [ ] If all stages pass, separately verify migration state using the read-only preflight evidence; do not infer migration readiness from table presence.

### P0 — Backup and migration safety
- [ ] Verify real encrypted backup archive, checksum manifest and isolated restore in a non-production environment.
- [ ] Keep migrations 029–033 and the high-risk locality gate untouched until evidence and separate explicit approval exist.

### P1 — PR #28 smoke workflow
- [x] Fix retry behavior for HTTP errors while retaining strict HTTP 200.
- [x] Restrict security-header validation to the final response block; suppress response-body logging.
- [x] PHP syntax workflow [49528923913](https://github.com/mssuf/madokmukto/actions/runs/49528923913) passed for current PR head.
- [ ] Obtain/verify a fresh review for head `83857b08fc0ebd5cdf5a2cf4293634a3a91a4593` and complete remaining required checks before merge.

### P1 — QA evidence
- [ ] Configure an approved staging URL and execute responsive browser QA; the latest browser step was skipped, not passed.
- [ ] Verify the final result of scheduled SEO audit [49529399584](https://github.com/mssuf/madokmukto/actions/runs/49529399584).

### P1/P2 — Ongoing platform work
- [ ] Expand authenticated RBAC/CSRF/upload and finance-integrity integration tests.
- [ ] Complete Bangladesh locality source/license/coverage matrix and staged parent-link validation; no canonical Production import.
- [ ] Continue mobile-first public-site/accessibility review and preview milestones.


## Latest Production Preflight — 2026-12-15
- [x] Confirm post-PR #29 report: 4/5 checks ready; 32 migration version records; failure at `migration tracking schema`, reference `e5ab85a53fab`; no DB changes.
- [x] Open PR #31 with 15 read-only diagnostic stages for migration tracking table/column/version retrieval and result handling.
- [ ] Complete PR #31 review and CI, merge and deploy; then request a fresh authenticated Preflight report.
- [ ] Do not run migrations 029–033 without separate approval and independently verified encrypted backup/checksum/isolated restore evidence.
- [x] SEO audit run [49529399584](https://github.com/mssuf/madokmukto/actions/runs/49529399584) completed successfully.


## Latest execution queue — 2026-12-15

- [x] Merge PR #31 migration-tracking diagnostic refinement as `d0fc966414b0309f39c8676b9c3850a3b85c5121`.
- [x] Pass Database Preflight Safety and 26-job PHP/integration CI; complete manual static security review after automated security-review setup failed.
- [ ] Verify HostNin deployment run `49532455126` and main PHP workflow `49532455249`.
- [ ] After deployment, verify Production smoke and obtain fresh authenticated Preflight result.
- [x] Open PR #32 to preserve curl transfer exit status independently of HTTP 200; 26-job workflow passed.
- [ ] Complete PR #32 review before merge; keep PR #28 open only until PR #32 supersedes it.
- [ ] No Production migrations 029–033 without separate approval and independently verified encrypted backup/checksum/isolated restore evidence.


## 2026-12-15 — Latest main and deployment checks

- [x] Merge PR #32 as `993dbe8843830d027be875a901b7359f8a1434e8`; preserve curl transfer exit status, strict HTTP 200 and final-response-only header checks.
- [x] Pass 26/26 PHP/integration CI and Code Review; close PR #28 as superseded.
- [ ] Verify HostNin deployment run `49532676085`, PHP workflow `49532676090` and Production smoke `49532676161`.
- [ ] After PR #31 is deployed and smoke passes, request a fresh authenticated Production Preflight report.


## 2026-12-15 — Latest deployment verified

- [x] PR #31 deployed successfully (HostNin `49532455126`); PHP/integration `49532455249` passed.
- [x] PR #32 deployed successfully (HostNin `49532676085`); Production smoke `49532676161` passed.
- [ ] Obtain fresh authenticated Production Preflight after PR #31 deployment; record only ready count, exact failing stage and reference.
- [ ] Continue diagnosis from the isolated stage; do not run migrations 029–033 without separate approval and independently verified backup/restore evidence.
