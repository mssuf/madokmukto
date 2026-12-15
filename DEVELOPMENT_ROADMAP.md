# Development Roadmap

**Baseline:** main commit `4df3c591daabacaf2febaa0d136c3f0cf84ee950` (2026-12-15).

## Priority 1 — Production database diagnostics and recovery safety
- Obtain a fresh authenticated Database Preflight result after PR #24 deployment and identify the exact failing sub-stage, if any.
- Keep diagnostics read-only and avoid exposing database names, credentials or raw SQL exception details.
- Design and verify real backup archive creation, encryption, checksum validation and isolated restore evidence.
- Keep high-risk locality migrations disabled until backup/restore proof and explicit approval exist.

## Priority 2 — Admin security and operational assurance
- Exercise authenticated CRUD and role/permission boundaries in disposable integration environments.
- Expand CSRF, session, upload, audit-log and authorization regression coverage.
- Separate public HTTP smoke checks from authenticated Production Admin acceptance tests.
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

## 2026-12-15 PR #24 verification

PR #24 is merged to main as `4df3c591daabacaf2febaa0d136c3f0cf84ee950`. HostNin FTP deployment run `49525439410`, the 26-job PHP syntax/integration workflow `49525439365`, and Production availability/security smoke test `49525612963` all succeeded. The code change consolidates base-table discovery into one read-only metadata inventory query and isolates subsequent diagnostic stages. This does **not** establish that the earlier Production Preflight failure is fixed; a fresh authenticated operator retest is still required. No Production database migration or data mutation was performed.

## Next release gate

1. Obtain the fresh Production Preflight result and capture only ready count, exact failure stage and reference ID.
2. If Preflight is ready, preserve the evidence and move to verified backup/restore readiness.
3. If it fails, investigate only the newly reported diagnostic stage; use approved private host logs if available, without requesting credentials.
