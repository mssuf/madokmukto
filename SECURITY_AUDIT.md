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


## 2026-12-18 — Release-gate security status

- PR #91 implements fail-closed OPcache handling: only explicit `opcache.enable === '0'` is treated as disabled; otherwise invalidation or reset must succeed. This is repository-level code, not HostNin runtime evidence.
- Codex previously raised P2 on treating unavailable `opcache_get_status()` as disabled. The code was corrected; final Codex review for latest HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8` is pending/not verified.
- CI [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464) failed due to a shell-test quoting defect; fixed in `c041a5581b36d1a10a123ff6ee597aeabc6fead8`. Replacement run [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) was queued/in progress at report time.
- Production routes, authenticated Admin/RBAC, OPcache runtime and database state are NOT VERIFIED. Isolated CI tests do not prove production runtime.
- No production DB operations were performed. Migration 034, backup creation and restore require separate evidence and approval.


## 2026-12-18 — Superseding release-gate evidence (latest verification)

- Main remains `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2`.
- PR #91 latest HEAD is `085976778c73402ee50c3da1bcace9c3c5c916d9`; PR remains OPEN and NOT MERGED.
- PR #91 CI run [50237240830](https://github.com/mssuf/madokmukto/actions/runs/50237240830) completed successfully: all 28 of 28 jobs are `completed / success`.
- Codex Code Review for exact PR #91 HEAD `085976778c73402ee50c3da1bcace9c3c5c916d9` is still RUNNING at this checkpoint. No final PASS is claimed; merge remains blocked.
- PR #92 previous HEAD `f763720077441da862c5a301a221b42a70c78351` had Codex Code Review completed with no findings and no unresolved findings. This checkpoint is being appended as a new documentation commit, so CI and Codex review must be rerun for the new PR #92 HEAD.
- Previous HostNin deployment [50235946194](https://github.com/mssuf/madokmukto/actions/runs/50235946194) passed FTP upload and FTPS read-back but failed live homepage footer/Facebook markup. No post-PR-91 deployment exists; FTP/FTPS, OPcache and live homepage markup for HEAD `0859767` remain NOT VERIFIED.
- Live public/Admin routes and Production Admin/RBAC/database state remain NOT VERIFIED where the available verifier could not access them. Isolated CI does not establish Production runtime.
- No Production database operation was performed; no destructive Production database operation is authorized by this checkpoint.
- Release decision: BLOCKED / NOT RELEASED. Do not merge either PR or declare Production Release Complete until all required exact-HEAD CI/review and post-merge deployment acceptance evidence is available.


## 2026-12-18 — Post-merge deployment and final gate update

- PR #91 was merged into `main` at `1e3f3bc034d0a5969241602d00a21ebad5250b83`. Its exact-HEAD CI run [50237240830](https://github.com/mssuf/madokmukto/actions/runs/50237240830) passed 28/28 and Codex Code Review completed with no findings or unresolved findings.
- Post-merge main CI [50237661955](https://github.com/mssuf/madokmukto/actions/runs/50237661955) completed successfully: 28/28 jobs.
- Post-merge HostNin deployment [50237661832](https://github.com/mssuf/madokmukto/actions/runs/50237661832) FAILED its live smoke gate. FTPS upload/sync and read-back of `index.php`, `.htaccess`, and `includes/facebook-page-embed.php` passed; FTP root-to-live-document-root probe passed; homepage OPcache was reported `INVALIDATED`; bare homepage returned HTTP 200 and Google verification meta was present. However, the direct `/index.php?__deploy_verify=...` response returned HTTP 200 but lacked `<footer class="site-footer">`, so deployment job exited 1. This is a live markup acceptance failure, not a successful deployment.
- Repository `index.php` at main commit contains the footer markup, so the mismatch between FTPS read-back source and direct live HTTP response remains unexplained. Do not weaken or remove the footer assertion. Further diagnosis needs safe live response/header/runtime evidence; no production file or database mutation was performed outside the automated deployment.
- PR #92 current checkpoint HEAD `2e411bcbdc98d7733b08e9d3e7d824c393b8bf00` passed CI [50237620944](https://github.com/mssuf/madokmukto/actions/runs/50237620944) 28/28 and its exact-HEAD Codex Code Review completed with no findings/unresolved findings. This superseding checkpoint must be appended before merge because the prior checkpoint predates the failed post-merge deployment; any resulting new PR HEAD requires its own fresh CI and Codex review.
- Production live routes beyond the deployment checks, authenticated Admin/RBAC, Production database/Migration 034 and backup/restore remain NOT VERIFIED where no direct evidence exists. Isolated CI is not proof of Production database state.
- No destructive Production database operation was performed or authorized.
- Release decision: BLOCKED / NOT RELEASED until the direct homepage markup mismatch is diagnosed and a new deployment run passes all gates.
