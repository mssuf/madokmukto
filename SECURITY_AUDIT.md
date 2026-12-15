# Security Audit

**Last repository review:** 2026-12-15  
**Scope:** repository configuration, selected PHP entry points, migrations and latest automated Production smoke evidence.

## Verified controls

- Admin routes require authentication and permission checks in the inspected database preflight/update entry points.
- Unauthenticated Analytics route returned HTTP 302 to authentication in the latest Production smoke test.
- High-risk locality migrations 029/030/031 require a server-side private configuration flag; default is disabled. A browser POST cannot enable this flag.
- Preflight diagnostic path is intended to remain read-only.
- GeoIP uses the direct socket peer address, rejects private/reserved IPs, does not trust forwarded headers, and stores coarse labels rather than raw visitor IPs.
- GeoIP data artifacts are denied direct web access; latest smoke test passed the private-artifact check.
- Secrets/private production configuration are excluded from normal FTP deployment.

## Open risks / not yet verified

- Full authenticated Admin RBAC and CRUD security have not been proven by the public unauthenticated smoke test.
- Production error logs are not accessible through the current approved workflow; do not infer their contents.
- Production DB migration state remains unconfirmed.
- Real backup archive encryption, checksum and restore have not been demonstrated. Backup metadata alone is insufficient.
- Full CSRF, XSS, SQL injection, upload validation, session hardening and finance-integrity coverage must be assessed module-by-module; do not mark the whole application audit complete based on a limited gate.
- PageSpeed/Lighthouse audit did not run because `PAGESPEED_API_KEY` was absent; this is a performance evidence gap, not a security pass.

## Preflight incident — 2026-12-15

- Fresh operator report: `initial application schema`, reference `12bf7a74a8ea`; operator confirms no database changes.
- The current code performs eleven sequential `information_schema.tables` prepared lookups for the base schema. A change is being prepared to consolidate these into one read-only inventory query and separately label query/fetch/normalization/evaluation/append failures.
- The actual Production exception is not yet known because approved access to the hosting error log is unavailable. Do not claim a root cause or ask for credentials.

## Required next actions

1. Deploy the diagnostic refinement only after CI and review; then verify the exact next stage from a fresh authenticated Preflight.
2. Build and test backup/restore evidence in a safe isolated environment.
3. Add authenticated Admin integration tests using disposable CI credentials/data only.
4. Re-run security and regression checks after each relevant code change.

No production credentials or private database identifiers should be committed to this document.


## 2026-12-15 — Latest Production Preflight evidence

- Operator supplied report: 3/4 checks ready; database connection, 11 required application tables and `community_localities` table are present. Preflight failed at `canonical locality schema`, reference `3d884d4a2e92`; operator confirms no database changes.
- Table existence is not proof that Migration 029–033 is applied or that canonical locality columns, enum values, indexes and relationships are correct.
- A follow-up code change separates canonical locality metadata query, execution, fetch, readiness evaluation, detail preparation and direct append for safer fault isolation. It is read-only and must pass CI/review before deployment.
- Production smoke run `49527187617` observed HTTP 401 on the homepage. The cause is not yet established; do not bypass access controls or weaken the expected HTTP 200 assertion.
- No production database mutation or migration was performed.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.


## 2026-12-15 — Security evidence update after PR #34

- PR #34 adds only read-only `information_schema.columns` and `information_schema.statistics` inspection plus in-memory evaluation/result assembly. It adds no DDL/DML and does not change authentication, authorization or migration approval gates.
- Pre-merge Database Preflight Safety passed; PR Code Review reported no major issues. This is a scoped code review, not a complete penetration test.
- Production smoke after deployment passed. The configured responsive browser QA job also passed; neither result proves every authenticated Admin permission path or every public workflow.
- Latest operator Preflight (before deployment) was 5/6 ready and stopped at Migration 029 locality schema, reference `c256f8f012a2). Await fresh post-deployment stage details.
- Keep migrations 029–033 gated. Production backup archive/checksum/restore evidence remains unverified.
- PR #33 has an open P2 review finding about preserving slower backoff on HTTP 429. A bounded 10/20/30/40-second rate-limit backoff and bounded transient retry logic have been added; latest CI/review are pending.
