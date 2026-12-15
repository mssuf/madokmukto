# Security Audit

**Last repository review:** 2026-12-15  
**Scope:** repository configuration, selected PHP entry points, migrations and latest automated Production smoke evidence.

## Verified controls

- Admin routes require authentication and permission checks in the inspected database preflight/update entry points.
- Unauthenticated Analytics route returned HTTP 302 to authentication in the latest Production smoke test.
- High-risk locality migrations 029/030/031 require a server-side private configuration flag; default is disabled. A browser POST cannot enable this flag.
- Preflight diagnostic path is intended to remain read-only. PR #24's initial schema inventory uses a metadata-only SELECT.
- GeoIP uses the direct socket peer address, rejects private/reserved IPs, does not trust forwarded headers, and stores coarse labels rather than raw visitor IPs.
- GeoIP data artifacts are denied direct web access; latest smoke test passed the private-artifact check.
- Secrets/private production configuration are excluded from normal FTP deployment.
- PR #24 passed the 26-job syntax/integration workflow; disposable CI runtime tests include multiple authenticated Admin modules and read-only responsive browser QA.

## Open risks / not yet verified

- CI integration tests use disposable environments and do not prove full authenticated Admin RBAC/CRUD on Production.
- Production error logs are not accessible through the current approved workflow; do not infer their contents.
- Production DB migration state remains unconfirmed.
- Real backup archive encryption, checksum and restore have not been demonstrated. Backup metadata alone is insufficient.
- Full CSRF, XSS, SQL injection, upload validation, session hardening and finance-integrity coverage must be assessed module-by-module; do not mark the whole application audit complete based on a limited gate.
- PageSpeed/Lighthouse audit scores are unavailable while `PAGESPEED_API_KEY` is absent.

## Preflight incident — 2026-12-15

- Fresh operator report: `initial application schema`, reference `12bf7a74a8ea`; operator confirms no database changes.
- PR #24 deployed a consolidated read-only `information_schema.tables` inventory query and separately labelled query/fetch/normalization/evaluation/append stages.
- CI, FTP deployment and Production smoke test succeeded for commit `4df3c59`.
- The actual Production exception is not yet known because approved access to the hosting error log is unavailable. A fresh authenticated Preflight result is required before declaring resolution.

## Required next actions

1. Ask operator to rerun authenticated Production Preflight and share only ready count, failure stage and reference ID.
2. Build and test backup/restore evidence in a safe isolated environment.
3. Continue authenticated Admin integration and security tests using disposable CI credentials/data only.
4. Re-run security and regression checks after each relevant code change.

No production credentials or private database identifiers should be committed to this document.
