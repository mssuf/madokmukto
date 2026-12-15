# Next Tasks

Updated: 2026-12-15  
Baseline: `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## P0 — Confirm Preflight diagnosis
- [x] Confirm latest authenticated Production Preflight report: failure at `initial application schema`, reference `12bf7a74a8ea`; operator reports no database changes.
- [x] Inspect the current `admin/database-preflight.php` path and existing read-only contract test.
- [ ] Merge and deploy the new single-query schema diagnostic, then capture the next exact failure stage/reference.
- [ ] If metadata query fails in Production, correlate the reference with private hosting error logs; never request credentials or database names.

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
