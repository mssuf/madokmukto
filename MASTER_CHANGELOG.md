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


## 2026-12-18 — Multi-tenant Phase 1C implementation (branch only)

- Re-verified `main` at `bf7ab215058b40908d2b0bef0688f8ec47e81f41`; PR #68 and #69 remain Draft/Open/Unmerged.
- Confirmed latest PR #68 PHP/integration CI and PR #69 PHP 7.0 + MySQL 8.0 registry CI completed successfully. PR #68 responsive browser execution was skipped because no approved staging URL was configured.
- Added offline tenant schema package generator, central authentication-table exclusion and source actor-FK rewrite.
- Added read-only tenant actor migration planner; it preserves historical actor IDs and existing FK ON DELETE/ON UPDATE rules, and leaves tenant-internal FKs unchanged.
- Added central actor attribution synchronization (ID, display name, active state only), tenant database connection isolation and exact-host runtime composition.
- Added Phase 1C tests and CI workflow targeting PHP 7.0 and disposable MySQL 5.7/8.0 environments.
- No Production DB access/migration/data change, RBAC change, hosting/DNS/SSL/Document Root/FTP change, merge or deployment occurred. CI status for Phase 1C is pending its run.


## 2026-12-18 — Phase 1C tenant isolation foundation verified

- Added offline tenant schema package generator using schema.sql and migrations 002–033; central Admin authentication and Website Registry tables are excluded.
- Added a non-Primary tenant identity marker, tenant-local actor references, and a read-only metadata planner that preserves historical actor IDs and referential actions.
- Added recoverable FK replacement using add-new-constraint then drop-old-constraint, including interrupted-run recovery.
- Added a separate guarded preview for retiring only empty central authentication tables in a verified tenant database.
- Added central-to-tenant attribution sync limited to ID, display name and active state.
- Added exact-host Registry-to-PDO resolution, private profile-to-website binding, and Admin assignment/RBAC checks before tenant PDO selection.
- CI run 50127569690 passed PHP 7.0, tenant package import and actor conversion on disposable MySQL 5.7 and 8.0, cross-tenant isolation and authorization contracts.
- Draft PR #70 opened on top of PR #69; PR #68/#69/#70 remain unmerged. Main remains at bf7ab215058b40908d2b0bef0688f8ec47e81f41.
- No Production database access/migration/data change, Admin permission change, hosting configuration change, tenant activation, merge or deployment occurred.


## 2026-12-18 — Admin Development Progress Dashboard updated on PR #70

- Added evidence-based Multi-Tenant Platform rows for Phase 1A Architecture, Phase 1B Registry, Phase 1C Tenant Isolation, HostNin isolation verification and Development tenant activation.
- Kept CI-tested separate from Production-verified and marked unverified hosting/activation gates as blocked.
- PHP 7.0 lint and dashboard contract passed in PR workflow run 50127262439.
- Dashboard update remains in Draft PR #70; no Production deployment occurred.

 
## 2026-12-18 — Phase 1D hosting readiness preflight

- Created branch feat/multi-tenant-phase1d-hosting-preflight from the Phase 1C implementation head; no PR merge.
- Added a non-mutating deployment target guard for exact onik domain/path and Primary-root overlap rejection, with path canonicalization and symlink tests.
- Added a SELECT-only information_schema inventory for tables, columns, primary/unique keys, foreign keys, actor references and version metadata.
- Added a JSON bootstrap preview for website_code=onik, environment=development, is_primary=0; it does not create databases or insert markers.
- Added dedicated Phase 1D CI workflow and contract tests.
- Added HOSTING_READINESS_REPORT.md, DATABASE_READINESS_REPORT.md, BACKUP_RESTORE_READINESS_REPORT.md and DEVELOPMENT_BOOTSTRAP_PREVIEW.md.
- Updated the Admin Development Progress Dashboard with Phase 1D evidence classifications and blockers.
- Hosting/DB/backup gates remain unverified or blocked. No Production DB access, data change, deployment, DNS/SSL/FTP/Document Root change, database creation, marker insertion, tenant activation or merge occurred.
