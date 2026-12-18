# Development Roadmap

**Baseline:** main commit `f61867e77d1c8664391717c665f6fd63deb98794` (2026-12-15).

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

## 2026-12-19 — Current verified priorities

1. **Migration 030 preflight:** Complete exact-HEAD CI and independent review for consolidated PR #108. Confirm the two-column ordered unique index, required tables/columns, InnoDB engines, primary keys, supporting indexes and foreign key. Do not apply any Production migration.
2. **Security policy and Scorecard:** Review PR #109 at its current head; merge only after independent review. Then verify the workflow actually executes on main, SARIF upload/publication succeeds, and a public Scorecard result is available. Verify and enable branch protection through an authorized repository-settings action only after approval.
3. **Production SEO discrepancy:** Inspect attempt 2 of run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510). Compare its exact request/result with production-health run [50338614381](https://github.com/mssuf/madokmukto/actions/runs/50338614381). Preserve HTTP 200 requirements; do not suppress or relabel a 403 without evidence.
4. **Database recovery safety:** Obtain fresh authenticated Preflight evidence, then verify an actual backup archive, checksum and isolated restore before any high-risk migration. Migration approval remains separate.
5. **Admin and national locality:** Continue module-by-module authenticated HTTP/MySQL and role tests; retain pagination/lazy loading and source provenance. CI success on disposable databases is not proof of Production schema readiness.
6. **Public/User/Founder experience:** Continue only after current PR/production gates are reconciled; use Figma for actual UI redesign work and preserve the approved production design.

All current priorities are evidence-based checkpoints, not declarations that the underlying Production work is complete.

### SEO audit rerun result — 2026-12-19

The second attempt of live SEO workflow run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510) passed. It verified homepage metadata and JSON-LD, robots rules, Admin login redirect/noindex behavior, sitemap XML with 9 unique HTTPS URLs, and HTTP 200 plus matching canonical metadata for all listed URLs. The earlier 403 was not reproduced; its cause remains unknown. Continue monitoring rather than weakening assertions.

### Migration 030 review refinement — 2026-12-19

PR #108 now additionally requires each staging table's PRIMARY index to contain exactly one column, id. This closes the composite-primary-key false-ready case. Validate exact HEAD b63d9e77957dea385bde6457bc2a4bd59acad0b1; earlier successful CI on 99bd0b8 does not validate this newer change.
