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


## 2026-12-18 — Multi-tenant platform roadmap

1. **Phase 1A — Architecture:** PR #68 documents central Admin identity, website registry ERD, isolation and threat model. Draft; not merged.
2. **Phase 1B — Registry foundation:** PR #69 adds migration 034, read-only registry/resolver interfaces and additive website access policy. PHP 7.0 and MySQL 8.0 CI passed. Draft; not merged.
3. **Phase 1C — Tenant actor conversion and registry integration:** current branch adds offline schema package generation, metadata-driven actor-FK migration planning, non-secret actor sync, exact-host-to-tenant connection selection and cross-tenant isolation contracts. Awaiting CI evidence and review.
4. **Phase 1D — Hosting readiness and isolated tenant bootstrap:** only after separate database capacity, live schema inventory, backup restore proof, DNS/SSL/Document Root/FTP mapping verification and explicit approval.
5. **Phase 1E — Controlled Development tenant activation:** isolated Development DB import, authenticated Admin tenant selection and end-to-end runtime tests; no Primary content or credentials copied.

No phase authorizes a Production migration or deployment by implication.


## 2026-12-18 — Phase 1C CI result

Phase 1C implementation PR #70 is open as Draft, based on Phase 1B PR #69. Full workflow run 50127569690 passed:
- PHP 7.0 syntax and contract checks.
- Generated tenant package import on MySQL 5.7 and MySQL 8.0.
- Tenant actor FK conversion with historical actor preservation and referential-action parity.
- Interrupted conversion recovery and replay.
- Central actor sync without credential or permission replication.
- Primary/Development PDO isolation and Admin authorization before tenant connection selection.

Next: review the PR chain, verify real HostNin capacity and mappings, collect a read-only Production FK inventory and prove backup restore in isolation. These gates precede any tenant provisioning or Production operation.


## Development Progress Dashboard — Multi-tenant milestones

The Admin Development Progress Dashboard source in PR #70 now tracks:
- Phase 1A Architecture (review required).
- Phase 1B Website Registry (CI tested, Draft PR).
- Phase 1C Tenant Actor Conversion and Isolation (CI tested, Draft PR).
- HostNin database/domain isolation verification (blocked).
- Development tenant activation (blocked).

Its completion percentage remains based on documented Production acceptance, not the number of code/CI milestones.

 
## 2026-12-18 — Phase 1D hosting readiness preflight

- Added a fail-closed onik deployment target guard and tests for exact domain/path, Primary overlap and symlink resolution.
- Added SELECT-only Production schema and foreign-key inventory queries.
- Added a non-mutating onik bootstrap preview and tests.
- Added evidence reports for hosting, database, backup/restore and bootstrap readiness.
- GitHub search reconfirmed main at bf7ab215058b40908d2b0bef0688f8ec47e81f41 and PR #68/#69/#70 open as Draft; no merge.
- Latest fetched Phase 1C pull_request workflow run 50127569690 passed all three jobs.
- HostNin FTP/Document Root mapping, DNS/SSL, MySQL version/capacity, separate Development DB and actual backup restore remain blocked or not verified.
- Phase 1D does not authorize provisioning, marker insertion, migration, deployment, DNS/SSL/FTP/Document Root changes or tenant activation.
