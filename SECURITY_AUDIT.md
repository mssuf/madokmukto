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


## 2026-12-15 — Post-PR #29 verification

- Canonical locality Preflight stage-isolation code from PR #29 is deployed at main commit `1e5b3941948fdf500b2b27be16ed61a7d49690a7`.
- PHP syntax/integration [49529148338](https://github.com/mssuf/madokmukto/actions/runs/49529148338) and Production smoke [49529399402](https://github.com/mssuf/madokmukto/actions/runs/49529399402) passed.
- The earlier Preflight reference `3d884d4a2e92` is from before this deployment. Request a fresh authenticated report and record only its ready count, exact failing stage and reference ID; do not request credentials or expose database identifiers.
- Production DB migration state remains unverified. No migrations/imports or writes were run.
- The responsive browser QA step was skipped because an approved staging URL was unavailable; do not count it as verified.
- Actual encrypted backup archive, checksum validation and isolated restore evidence remain absent. High-risk migration gate must remain disabled.
- PR #28 retry workflow change remains open; it keeps strict HTTP 200 and checks headers from the final response only. Current-head review is still required before merge.


## 2026-12-15 — Migration tracking Preflight incident

- Operator's latest report: 4/5 checks ready; database connection, base schema, canonical locality table and migration tracking (32 version records) display as ready; completion fails at `migration tracking schema`, reference `e5ab85a53fab`.
- The broad stage does not identify which metadata query, column check, version SELECT/fetch, normalization or result operation failed. It is not safe to infer the root cause from the displayed row.
- PR #31 adds 15 distinct diagnostic stages using metadata reads and SELECT only. CI/review/deployment are pending.
- No migration, DDL, DML, import, backup or restore operation was run. Migration gate remains unchanged.


## 2026-12-15 — Latest migration-tracking diagnostic review

- PR #31 merged as `d0fc966414b0309f39c8676b9c3850a3b85c5121`. Its changes are limited to read-only metadata queries and SELECTs, stage-specific result handling and contract tests; no DDL/DML was added.
- Database Preflight Safety and 26-job PHP/integration workflows passed. Automated Code Review returned no major issues. The automated security-review service repeatedly failed during setup; manual review confirmed permission checks remain in place, identifiers are fixed literals, and no write statements were added.
- Production deployment remains pending until HostNin run `49532455126` and main PHP workflow `49532455249` complete.
- PR #32 addresses curl transfer failure handling in the production smoke workflow; 26-job CI passed and review is pending.


## 2026-12-15 — Production smoke transfer integrity

- PR #32 merged as `993dbe8843830d027be875a901b7359f8a1434e8`; the smoke workflow now fails on nonzero curl transfer exit even if the last received HTTP code is 200.
- Strict HTTP 200 and final-response-only security-header validation remain intact. Response bodies, cookies, redirect targets and raw curl diagnostics are not logged.
- 26-job PHP/integration CI passed and Code Review found no major issues. Production deployment/smoke evidence is pending.


## 2026-12-15 — Post-deployment verification

- PR #31 and PR #32 are merged and deployed. PR #32 Production smoke run `49532676161` passed after HostNin deployment `49532676085`.
- Migration tracking Preflight now reports granular read-only stages; a fresh authenticated result is needed to locate the next issue.
- No Production database migration, import, backup, restore or data write was performed.
