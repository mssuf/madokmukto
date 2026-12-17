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


## Multi-tenant platform — verified continuation 2026-12-18

- [x] Re-verify main SHA and PR #68/#69 status before Phase 1C work.
- [x] Confirm latest PR #68 and PR #69 CI runs completed successfully; note the skipped responsive browser test due to missing approved staging URL.
- [x] Add offline tenant schema package generator (source schema + migrations 002–033; excludes central auth and registry tables).
- [x] Add read-only metadata planner for tenant-only Admin actor FK conversion, preserving delete/update rules.
- [x] Add central-to-tenant actor attribution sync contract without credentials or permissions.
- [x] Add host registry -> private tenant DB profile connection service and fail-closed isolation checks.
- [x] Add disposable-database tests and PHP 7.0 / MySQL 5.7 / MySQL 8.0 CI workflow.
- [ ] Confirm Phase 1C CI jobs all pass and review any failing annotations.
- [ ] Review PR #68, #69 and Phase 1C PR independently; do not merge without explicit approval.
- [ ] Obtain read-only Production FK inventory and verify HostNin separate DB capacity and runtime version.
- [ ] Verify DNS, SSL, FTP root and Document Root mappings for Primary and onik.
- [ ] Restore-test backup in isolation before requesting any Production DB operation.
- [ ] Only then prepare a separately approved Development tenant bootstrap; do not activate it automatically.


## Multi-tenant platform — Phase 1C CI verified (2026-12-18)

- [x] Verify Phase 1A PR #68 and Phase 1B PR #69 status and latest CI.
- [x] Build offline tenant schema package from base schema and migrations 002–033.
- [x] Exclude central authentication and Website Registry tables from tenant schema.
- [x] Add explicit non-Primary tenant database identity marker.
- [x] Add read-only, recoverable actor-FK conversion planner preserving delete/update rules.
- [x] Preserve tenant-internal foreign keys.
- [x] Add central actor attribution synchronization without credential/role replication.
- [x] Add guarded preview for empty central auth-table retirement.
- [x] Resolve exact hostname to website registry, check central RBAC + website assignment before tenant PDO selection.
- [x] Verify cross-tenant DB separation, profile ownership and host-spoof rejection.
- [x] Pass PHP 7.0 contracts and full tenant schema import/actor migration on disposable MySQL 5.7 and 8.0 (run 50127569690).
- [x] Open Draft PR #70, based on PR #69; no merge.
- [ ] Complete PR #70 pull_request workflow and independent review.
- [ ] Review PR #68, #69 and #70 as a dependency chain; do not merge without explicit approval.
- [ ] Verify HostNin second DB capacity, actual DNS/SSL/Document Root/FTP mappings and live read-only FK inventory.
- [ ] Restore-test backups in isolation.
- [ ] Only then prepare a separately approved Development tenant bootstrap and activation.


## Admin Development Progress Dashboard — Phase 1C update

- [x] Add Phase 1A/1B/1C milestones and PR evidence.
- [x] Distinguish CI-tested from Production-verified work.
- [x] Mark HostNin isolation verification and tenant activation as blocked until independently verified.
- [x] Pass PHP 7.0 lint and dashboard contract in workflow run 50127262439.
- [ ] Review and merge PR #70 only after the PR dependency chain and hosting/backup gates are approved.
- [ ] Deploy the dashboard update only through the approved Production release process.

 
## Multi-tenant platform — Phase 1D preflight (2026-12-18)

- [x] Reverify main baseline and PR #68/#69/#70 open/Draft/unmerged state.
- [x] Fetch latest known Phase 1C PR workflow run 50127569690; all three jobs passed.
- [x] Add read-only schema/FK inventory SQL.
- [x] Add onik deployment target isolation guard and tests.
- [x] Add non-mutating Development tenant bootstrap preview and tests.
- [x] Add hosting, database, backup/restore and bootstrap evidence reports.
- [x] Update Admin Development Progress Dashboard source on the Phase 1D branch.
- [ ] Run Phase 1D CI and review its actual result.
- [ ] Obtain HostNin read-only evidence for DNS, SSL, FTP root, both actual Document Roots, MySQL version/quota and separate Development DB availability.
- [ ] Obtain actual backup archive, checksum and isolated restore evidence.
- [ ] Review Phase 1D report before any separately approved Phase 1E provisioning.
