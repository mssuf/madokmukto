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
