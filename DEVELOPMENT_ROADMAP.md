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


## 2026-12-15 — Roadmap update after PR #34

1. P0: rerun authenticated Production Database Preflight after PR #34 deployment and capture ready count, exact Migration 029 substage and reference.
2. P0: keep migrations 029–033 blocked until actual encrypted backup archive, checksum and isolated restore evidence exist and separate explicit approval is granted.
3. P1: finish PR #33 CI and review for rate-limit-aware SEO live-audit retries; retain strict HTTP 200 and safe logging.
4. P1: maintain public feature and Admin module status matrices; distinguish source/CI coverage from verified Production ACTIVE state.
5. P1: continue mobile-first public journey and Admin acceptance testing; use the successful configured responsive browser QA as baseline, not full-site certification.
6. P2: verify PageSpeed scores only after approved API configuration; no score is claimed from a workflow success alone.
