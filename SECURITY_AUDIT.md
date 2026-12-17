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


## 2026-12-17 — Security assurance continuation

- Tracker 2.0 proposed permission identifiers remain unregistered and default-deny until review and explicit approval.
- PR #63 and #64 CI runs are green, but Phase 1 browser viewport execution was skipped because no approved staging URL was configured.
- No authenticated Production DB inventory or approved HostNin/nginx/WAF log evidence was available.
- No Production mutation, deployment, merge, permission expansion or security exception was performed.


## 2026-12-17 — Development Tracker 2.0 Continuation 07

- Verified main remains `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- PR #63: Open/Draft/Not merged; head `bf2c06a41fac19a49a6fc70a7c927359dc8180cf`; PHP workflow run `50095225799` success (26/26 jobs).
- PR #64: Open/Draft/Not merged; head `19b36cb9eb4f4e3e0c4f06928bf71e32abde5711`; PHP workflow run `50096614897` success (26/26 jobs). Actual responsive browser execution steps were skipped because no approved staging URL was configured; browser acceptance remains NOT RUN.
- PR #65: Open/Draft/Not merged; base is the Phase 1 architecture branch at `19b36cb9eb4f4e3e0c4f06928bf71e32abde5711`; its latest head is recorded in the PR itself. The PR changes 12 files. No PR or push workflow run exists for the head. The current `.github/workflows/php-lint.yml` limits pull_request and push triggers to `main`, explaining why this stacked PR does not trigger it. CI is NOT RUN / NOT VERIFIED.
- The 24 Tracker entries are logical modules, not 24 existing PHP routes. Source review identified the actual existing route and permission boundaries; the remaining dedicated Tracker routes are planned and do not yet exist. New `development.*` permissions remain unregistered/default-deny.
- Conceptual ERD and reuse matrix were qualified: polymorphic audit/evidence/issue references are logical links, not approved physical foreign keys. Exact PK/FK types and Production schema inventory remain unverified.
- Lifecycle edge cases, independent approval, evidence expiry/supersession, threat mitigations and additional acceptance cases were documented. These remain proposed controls until implemented and tested.
- No application code, SQL migration, permission registry, Production database, deployment configuration or secret was changed. PRs #63/#64/#65 remain unmerged.
- Production deployment evidence still applies only to the previously verified main SHA. SEO HTTP 403 remains unresolved pending approved HostNin/nginx/WAF logs. Authenticated read-only Production DB inventory remains blocked pending an approved channel.


## 2026-12-17 — Development Tracker 2.0 Continuation 08

- Main remains `bf7ab215058b40908d2b0bef0688f8ec47e81f41`.
- PR #63: Open/Draft/Not merged; head `bf2c06a41fac19a49a6fc70a7c927359dc8180cf`; prior workflow run `50095225799` passed 26/26.
- PR #64: Open/Draft/Not merged; head `19b36cb9eb4f4e3e0c4f06928bf71e32abde5711`; prior workflow run `50096614897` passed 26/26; actual browser execution was skipped, so browser acceptance is NOT RUN.
- PR #65: Open/Draft/Not merged, stacked on the Phase 1 architecture branch; 12 changed files. No `pull_request` or `push` workflow run exists. The main PHP workflow has a read-only `workflow_dispatch` trigger; manual dispatch on the exact PR #65 branch is documented but has not been executed. CI remains NOT RUN / NOT VERIFIED.
- Repository-source relationships in migrations 007, 013–016, 019, 028, 030 and 032–033 were reviewed. Migrations 029/031 extend existing locality semantics. This does not prove Production migration application.
- ERD direct links to audit, backup and migration ledger were removed; conceptual polymorphic references are explicitly non-FK pending design approval.
- Five-role route/action permission matrix is documented from central RBAC and actual PHP guards. New `development.*` permissions remain unregistered/default-deny.
- No application code, SQL migration, Production DB, permission registry, merge or deployment changed.
- Production DB inventory, authenticated browser acceptance, and SEO 403 log diagnosis remain blocked by missing approved external evidence.
