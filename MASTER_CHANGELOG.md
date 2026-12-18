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


## 2026-12-18 — Founder Knowledge Hub Phase 2B

- Added Migration 034: additive source registry and editorial review queue schema with canonical URL and normalized-content hash uniqueness.
- Added authenticated Admin Source Management and Review route with role permissions, CSRF validation, transactional audit logging, HTTPS source validation, source lifecycle and manual editorial intake/review.
- Added permission-aware Admin navigation.
- Added source-management and migration safety contract tests; wired tests into PHP 7.0 CI and HostNin pre-deployment gates.
- No production database migration or live deployment is claimed. Automated RSS/API collection remains blocked pending exact authorized source URLs and platform access.


## 2026-12-18 — Founder Knowledge Hub Phase 2C verification checkpoint

- Re-verified `main` head at `4c1dec9a1bb5b23b3bcd371ddecc4adbd5c0b10c`; this matched the supplied baseline at checkpoint time.
- Inspected the PHP 7.0 CI workflow, Founder source-management contract, Migration 034 SQL contract and HostNin deployment gate. These checks are wired into workflows, but wiring is not a test pass.
- PHP Actions run `50151380067` remained queued; HostNin deployment run `50151380194` remained pending. No PHP 7.0 validation or deployment success is claimed.
- Responsive browser job passed as a job while actual site checks were skipped due to missing approved `RESPONSIVE_QA_BASE_URL`.
- Available local runtime was PHP 8.4 without MySQL or Docker; isolated MySQL migration/runtime tests were not executed. Live routes could not be independently fetched through the available verification channel.
- Backup/restore evidence was not available for review. Migration 034 remains unapplied to Production; no Production database change was made.
- Automatic publication and automated RSS/API collection remain disabled pending approved publishing policy, exact authorized source URLs and feed/API permissions.


## 2026-12-18 — Founder Knowledge Hub Phase 2C retry

- Added disposable MySQL integration test for Migration 034 fresh apply/replay, unique URL/hash constraints, verified disabled-source reactivation, soft-remove protection and transaction rollback.
- Added a dedicated MySQL 8.0 integration job to PHP Actions and extended the Founder source-management contract for verification/reactivation behavior.
- Commits: `aa19ab000e036a370112dd2683b3f786648d3110`, `2404f5208f17528f8938cbdb2c60854fa9b5770c`, `c4535a4570bb3fc3b720557c110c70f3f42ac625`, `072fe2e3ce999b3af65067865f08dbd9081f9ce9`.
- At checkpoint, PHP Actions run `50152159575` and its Founder MySQL job were queued; HostNin run `50152159626` was pending. No CI or deployment success is claimed.
- Public web verification could not access the live Founder/Admin routes. No backup/restore evidence was available. Production Migration 034 remains unapplied.


## 2026-12-18 — Phase 2C runtime completion re-check

- Re-queried recent commits: latest observed `main` head before this documentation update was `cad4bd37be002b16cd358a75f863ad5de1d9bdf3`.
- Earlier PHP Actions run `50152159575` and Founder MySQL job `154652410001` remain queued; earlier HostNin run `50152159626` remains pending with no jobs returned.
- A newer push-triggered PHP run `50152248162` was created for the same observed main head. Its PHP syntax job `154652726549` and Founder MySQL job `154652726950` are queued. The newer HostNin run `50152248023` is pending; its job list is not yet available.
- The PHP workflow config explicitly requests PHP 7.0 and includes the Founder source contract, Migration 034 idempotency contract and permission/route contracts. These are configured checks only; no pass is confirmed while the run remains queued.
- Responsive QA jobs report success, but Playwright installation and the actual Homepage/Admin browser checks were skipped because the approved QA base URL is absent. This is not a responsive runtime pass.
- The dedicated Migration 034 MySQL test source covers fresh apply/replay, source URL/canonical URL/hash uniqueness, disabled verified-source reactivation, soft-remove protection and transaction rollback. It is currently queued, not passed.
- The MySQL test is schema-level only: it does not perform authenticated Admin HTTP login, per-role CRUD, CSRF rejection or persisted audit verification. Existing Admin core/runtime jobs are separate and do not prove Founder route lifecycle coverage.
- Founder route and public founder profile could not be fetched through the available web verification channel. This is an access limitation, not proof of an origin outage or successful deployment.
- No verifiable backup-and-restore evidence was found in this verification. Migration 034 remains unapplied to Production; no Production database changes were made.
- Automatic collection and automatic public publication remain disabled. Editorial approval is not equivalent to public publication.


## 2026-12-18 — Phase 2C authenticated runtime implementation

- Added `tests/founder-knowledge-hub-http-runtime.php`: synthetic Admin/editor accounts, disposable MySQL, local PHP HTTP server, login, role-specific access, missing-CSRF rejection, source add/edit/verify/disable/reactivate/soft-remove, editorial submit/approve/correct/reject/takedown, audit persistence and no-auto-publication assertions.
- Added dedicated GitHub Actions job `Founder Knowledge Hub authenticated HTTP/MySQL runtime` with an isolated MySQL 8.0 service. The job is configured but not yet passed.
- Fixed a native-PDO parameter reuse issue in the source verification UPDATE by using distinct `:verified_by` and `:updated_by` placeholders; the authenticated runtime test exercises this path.
- Latest main SHA: `a1d1be27d6215427cb5499848751783d03a646ba`.
- PHP workflow run `50153171386`: PHP lint job `154655960468`, Founder authenticated HTTP job `154655960823`, and Migration 034 isolated MySQL job `154655961057` are queued. No pass is claimed.
- HostNin deployment run `50153171355` is pending and returned no job records at this check; deployment is not confirmed.
- Direct checks of `/admin/founder-sources.php` and `/founder/founder.php` were inaccessible through the available web verification channel; this does not establish origin outage or deployment success.
- No verifiable backup-and-restore evidence is available. Production Migration 034 remains unapplied; no Production database changes were made.
- PHP 7.0 CI, MySQL replay/duplicate/rollback, authenticated HTTP, HostNin deployment and live route checks remain pending. Automatic public publication and external source collection remain disabled.


## 2026-12-18 — Phase 2C runner recovery and deployment verification

- Re-verified `main` at `5c51e04857776b5e7e25828a90868855de3aa90e`.
- PHP Actions run `50153171386` remains queued. Its job list contains 28 jobs; 27 are queued with no runner assignment (`runner_id=0`, empty runner name). Specifically, PHP lint `154655960468`, Founder authenticated HTTP `154655960823` and Migration 034 MySQL `154655961057` remain queued. No execution logs or successful conclusions are available.
- Responsive QA job `154655961016` is marked success but its actual Playwright/browser checks were skipped; no browser QA pass is claimed.
- HostNin run `50153171355` is completed/cancelled and returned no jobs. No FTPS transfer, successful deploy or exact deployed commit is verified.
- Inspected workflow configuration. PHP CI specifies PHP 7.0 and the Founder contract/MySQL tests. HostNin workflow specifies PHP 7.0 and contract gates, required FTP secrets, FTPS upload and post-deploy smoke checks. Workflow configuration alone is not execution evidence.
- The available web verification channel cannot access the homepage, `/admin/founder-sources.php` or `/founder/founder.php`; this does not establish an origin outage.
- No verifiable backup archive or successful isolated restore evidence was found. Production Migration 034 remains unapplied; no Production database change was made.
- Automatic external collection and automatic public publication remain disabled. Runner assignment/scheduling and absent backup/restore evidence remain blockers.


## 2026-12-18 — Phase 2C runner and backup access re-check

- Latest main before this checkpoint: `e5766c6dc8c5b7042161ce6f138035e0f283590d`.
- New PHP Actions run `50153956055` for this SHA is queued. Its 28 jobs include PHP syntax job `154658734253`, Founder authenticated HTTP job `154658734605`, and Migration 034 MySQL job `154658734697`; all three are queued with `runner_id=0`, no runner name, and no execution steps/logs.
- Responsive QA job `154658734684` completed successfully only as a workflow wrapper; Playwright installation and actual browser checks were skipped because the approved QA base URL is absent.
- New HostNin run `50153956043` is pending and has zero jobs returned. No FTPS transfer or deployed SHA is verified.
- GitHub's public status page reports Actions operational at this check; its recent Dec 16 Docker-related incident was marked resolved. This does not identify the cause of this repository's queued jobs. Repository Actions permission/billing/concurrency administration endpoints are not available through the current connection, so account limits cannot be confirmed or ruled out.
- The local execution environment has PHP 8.4 only, with no PDO MySQL extension, MySQL client/server, or Docker; outbound GitHub access is unavailable. Therefore PHP 7.0 lint, Founder contract, Migration 034 integration, and authenticated HTTP tests could not be executed locally.
- Direct web verification could not access the homepage, `/admin/founder-sources.php`, or `/founder/founder.php`; live origin status remains undetermined.
- Termalin server/backup access is unavailable because the linked Termalin trial has ended; no backup archive or isolated restore evidence can be collected through that connector at this time.
- Production Migration 034 remains unapplied; no Production database changes were made. Automatic public publication remains disabled.


## 2026-12-18 — Phase 2C Actions queue and HostNin re-check

- Verified main remains `fa0aeaa94f9d20c9d4eb5d844d0c2ea0fd94f72c` at the start of this checkpoint.
- Latest PHP run for main: `50154279604` (head SHA `fa0aeaa94f9d20c9d4eb5d844d0c2ea0fd94f72c`), status `queued`. It has 28 jobs: 27 queued and 1 completed. PHP syntax job `154659886271`, Founder authenticated HTTP/MySQL job `154659886729`, and Migration 034 isolated MySQL job `154659886855` are queued with no assigned runner and no execution steps/logs.
- The only completed job, responsive QA `154659886726`, had Playwright/Chromium installation skipped and the actual browser verification step skipped because no approved staging URL was configured. Its workflow-wrapper success is not a browser QA pass.
- Latest HostNin run: `50154279602`, status `pending`, job list empty at check time. Earlier run `50153956043` ended `cancelled`. No FTPS transfer, deployment success, or deployed SHA is verified.
- GitHub repository metadata confirms the connected identity has repository `admin=true`, `maintain=true`, and `push=true`. The GitHub connector rejects the Actions permissions/settings endpoints and does not expose account billing/concurrency allocation. Thus plan concurrency, spend limits, and account-level runner constraints remain unverified; do not attribute the queue to them.
- Official GitHub Status page displayed All Systems Operational and Actions Operational at inspection. This does not establish why this repository's jobs remain queued; one QA job did receive a hosted runner, so it is not accurate to say no runner was available to any job.
- Local execution environment has PHP 8.4.24 only; PHP 7.0, MySQL/MariaDB client/server, PDO MySQL, Docker/Podman, and a checked-out repository are unavailable. PHP 7.0 lint, Founder contract, isolated MySQL migration tests, and authenticated HTTP runtime were not executed locally.
- Public homepage, Founder profile `/founder/founder.php`, and Admin source page `/admin/founder-sources.php` remain inaccessible to the available web verifier; live origin status and deployed revision remain undetermined.
- Termalin server access remains unavailable because the linked trial has ended. No server backup archive or isolated restore evidence is available. Do not retry Termalin until access is restored through the user's account.
- Production Migration 034 remains unapplied; no Production database or file changes were made. Automatic public publication remains disabled.


## 2026-12-18 — Phase 2C later execution re-check

- Re-verified main at a2e918771cca6a2c001b0400b5fbe7c38849022e.
- PHP Actions run 50154586820 targets that SHA and is queued. It contains 28 jobs: 27 queued and one completed wrapper. PHP syntax job 154660964383, Founder authenticated HTTP/MySQL job 154660964506, and Migration 034 isolated MySQL job 154660964536 remain queued without execution steps/logs.
- Responsive QA wrapper 154660964417 completed, but Playwright/Chromium installation and actual browser verification were skipped due to the missing approved staging URL; no browser QA pass is claimed.
- HostNin automatic FTP run 50154586791 remains pending with an empty job list. No FTPS transfer or deployed commit SHA is verified.
- Repository-level permissions for the connected identity include admin, maintain and push. The available GitHub connector cannot retrieve Actions settings or account billing/concurrency evidence; the queue cause remains undetermined.
- The homepage, /founder/founder.php and /admin/founder-sources.php remain inaccessible through the web verifier; this does not prove an origin outage.
- PHP 7.0 lint, Founder contract, isolated Migration 034 MySQL tests and authenticated Founder HTTP lifecycle have not completed successfully. No backup archive/isolated restore evidence is available because Termalin access remains unavailable after the linked trial ended.
- Production Migration 034 remains unapplied; no Production changes were made. Automatic public publication remains disabled.


## 2026-12-18 — PR #91 release-gate evidence

- Verified main SHA `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2`; PR #91 latest HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8`.
- CI [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464) failed at `tests/deployment-smoke-contract.sh:39` because `$state` expanded under `set -u`. Corrected the assertion to search for the literal variable token; commit `c041a5581b36d1a10a123ff6ee597aeabc6fead8`.
- CI [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) was queued/in progress at report time; outcome pending.
- Codex review for latest HEAD was running; no final review result available at report time.
- No merge, production deployment or production database mutation performed in this continuation.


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
