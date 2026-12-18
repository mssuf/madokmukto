# Madokmukto Foundation — Project Status

**Last verified:** 2026-12-15  
**Repository:** `mssuf/madokmukto`  
**Production:** https://madokmuktofoundation.com/  
**Default branch:** `main`  
**Verified main commit:** `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## Current state

- PHP/MySQL foundation with UTF-8 support and modular public/admin areas.
- Public homepage, contact, volunteer join, donation information, privacy, terms and sitemap routes are responding in the latest production smoke test.
- Admin login route responds; unauthenticated protected Analytics route redirects to login.
- Local Bangladesh-only DB-IP Lite GeoIP lookup is designed to process the direct peer IP transiently and retain only coarse country/region/city labels. It does not trust forwarded IP headers and does not store raw visitor IPs in the analytics location table.
- GeoIP binary and version artifacts are blocked from direct public HTTP access.
- CI, PHP 7.0 syntax gate, HostNin FTP deployment, production smoke test and SEO workflow are enabled.

## Important operational limitations

- Production DB migrations 029–033 have **not** been confirmed applied. Do not assume schema changes are live.
- Migration 029/030/031 are protected by a server-side configuration gate. The gate is disabled by default; do not enable it without independently verified encrypted backup archive, SHA-256 evidence, isolated restore proof and explicit migration approval.
- Backup Operations metadata is not evidence that an actual backup archive exists or can be restored.
- Latest Production preflight (operator report) passes connection, all 11 base tables and `community_localities`; it stops at `canonical locality schema` (reference `3d884d4a2e92`). The earlier initial-schema failure has progressed after PR #27. A diagnostic PR now splits canonical-locality query/fetch/evaluation/append stages; root cause remains unconfirmed.
- The latest deployment smoke tests do not prove authenticated Admin CRUD, full RBAC, finance integrity, or database migration state.
- Google PageSpeed mobile workflow completed in needs_api_key mode; no Lighthouse scores were produced.

## Current production confidence

Public route availability and selected security/asset checks: **verified by automated smoke test**.  
Authenticated Admin workflows and live DB migration state: **not yet verified**.  
Nationwide village/mouza/ward dataset completeness: **not yet verified**.

## Working rules

Follow the repository's Master Development Command: inspect before changing, preserve working features, use PR-based changes, test before merge, deploy only through the approved GitHub Actions workflow, and never claim unverified production or database state.


## 2026-12-15 — Latest verified continuation

- Current main baseline: `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` (PR #27 and PR #26 merged).
- PR #27's Preflight diagnostic change passed all 26 PHP/integration jobs and the Database Preflight Safety workflow; HostNin FTP deployment for commit `7e1251b` succeeded.
- Latest authenticated Production Preflight report (operator supplied): 3/4 checks ready; database connection, 11-table initial application schema and `community_localities` table are ready. Completion fails at `canonical locality schema`, reference `3d884d4a2e92`. Operator confirms no database changes.
- PR #28 proposes retrying HTTP error responses in the Production smoke workflow and suppressing response-body output. It is not merged; its review/CI remain pending.
- Production smoke run `49527187617` failed because the homepage request returned HTTP 401. The hosting-side cause is not established. A subsequent main-branch deployment for `1a691d1` was still in progress at last verification.
- Current follow-up PR isolates canonical locality metadata query, execution, fetch, readiness evaluation, detail preparation and direct result append. This is diagnostic only; Production root cause remains unconfirmed.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.


## 2026-12-18 — Founder Knowledge Hub Phase 2B code status

- Main repository now includes additive Migration 034 for Founder Knowledge Hub source registry and editorial review records.
- Admin route `/admin/founder-sources.php` is implemented in code with source add/edit/verify/disable/soft-remove, manual editorial intake, approve/reject/correct/takedown, central RBAC, CSRF and required audit writes.
- PHP CI and HostNin deployment workflow include source-management and migration safety contract tests.
- Migration 034 has **not** been applied to Production. The Admin route will show a safe schema-not-ready message until the migration is approved and applied.
- No public-source RSS/API collector is active. Exact organization-authorized source URLs and platform API/feed permissions have not been provided; no network fetching or automatic publication is enabled.
- Latest code is in GitHub main; PHP 7.0 CI, deployment and live route must be checked from the current workflow runs before claiming operational readiness.


## 2026-12-18 — Founder Knowledge Hub Phase 2C verification checkpoint

- Re-queried repository history: `main` head remained `4c1dec9a1bb5b23b3bcd371ddecc4adbd5c0b10c`, matching the Phase 2C supplied baseline at verification time.
- PHP Actions run `50151380067` was queued, including the PHP syntax job and multiple MySQL runtime jobs. No PHP 7.0 lint or Founder contract test pass is confirmed.
- HostNin deployment run `50151380194` was pending. No deployment result is confirmed.
- Responsive browser QA job completed successfully only as a workflow job; the actual Homepage/Admin browser test steps were skipped because `RESPONSIVE_QA_BASE_URL` was not configured.
- Live `/admin/founder-sources.php` and `/founder/founder.php` could not be independently fetched through the available verification channel. This is not evidence of a confirmed origin-server outage.
- Local runner provides PHP 8.4 only; MySQL client/server and Docker are unavailable. Therefore isolated Migration 034 execution, replay, uniqueness and authenticated lifecycle/rollback tests were not run in this checkpoint.
- No backup/restore evidence was available for review. Migration 034 has not been applied to Production; no Production data was changed.
- No automatic publication or RSS/API collection is active. Exact authorized source URLs and platform permissions remain outstanding.


## 2026-12-18 — Founder Knowledge Hub Phase 2C retry implementation

- Starting baseline verified as `2f1f50fce20b7437cc358a75f863ad5de1d9bdf3`.
- Added isolated MySQL integration test `tests/founder-knowledge-hub-mysql-integration.php`. It applies Migration 034 twice in a disposable test database, checks source URL/canonical URL/hash uniqueness, tests reactivation of a disabled verified source, confirms soft-removed sources are not reactivated through that path, and checks transaction rollback.
- Added dedicated MySQL 8.0 service job to `.github/workflows/php-lint.yml`; extended the Founder source contract to assert verification sets the source active.
- New code commits: `aa19ab000e036a370112dd2683b3f786648d3110`, `2404f5208f17528f8938cbdb2c60854fa9b5770c`, `c4535a4570bb3fc3b720557c110c70f3f42ac625`, `072fe2e3ce999b3af65067865f08dbd9081f9ce9`.
- Latest observed PHP Actions run `50152159575` was queued. The dedicated Founder MySQL job `154652410001` was queued; no test result is claimed.
- Latest observed HostNin deployment run `50152159626` was pending. No deployment success is claimed.
- Public web verification could not access `/admin/founder-sources.php` or `/founder/founder.php`; this channel cannot establish live origin status.
- Local runner has PHP 8.4 but no MySQL/MariaDB client/server or Docker, so the isolated DB test was not run locally. The CI MySQL job must complete before claiming it passed.
- No backup/restore evidence was available; Migration 034 remains unapplied to Production. Authenticated Admin HTTP execution and actual HostNin route verification remain outstanding.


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

- Latest main SHA re-verified: `5c51e04857776b5e7e25828a90868855de3aa90e`.
- PHP workflow run `50153171386` is still `queued`; 27 of 28 jobs remain queued. PHP lint `154655960468`, Founder authenticated HTTP `154655960823`, and Founder Migration 034 MySQL `154655961057` are queued with no assigned runner (`runner_id=0`, no runner name). No test log or pass result is available.
- Responsive QA job `154655961016` is marked success, but actual Playwright/browser execution was skipped. It is not accepted as responsive runtime evidence.
- HostNin run `50153171355` is `completed/cancelled`; no deployment job record exists. No FTP upload or deployed commit is verified.
- Workflow configuration was inspected: PHP CI requests PHP 7.0 and includes Founder source contract and Migration 034 isolated MySQL integration; HostNin workflow includes PHP 7.0 and contract preflight, FTPS upload and post-deploy HTTP checks. These configured steps did not execute in the cancelled run.
- Live homepage, `/admin/founder-sources.php` and `/founder/founder.php` could not be fetched by the available web verification channel. Origin availability is undetermined.
- No verifiable backup archive or successful restore evidence is available. Migration 034 remains unapplied to Production; no Production database changes were made.
- Automatic public publication and external source collection remain disabled.
- Runner scheduling/assignment is the immediate blocker; the precise GitHub infrastructure cause cannot be established from the available metadata. PHP lint, Founder contract, MySQL lifecycle, authenticated HTTP, HostNin deployment and live-route checks remain unverified.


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

- Latest verified main SHA: a2e918771cca6a2c001b0400b5fbe7c38849022e.
- PHP workflow run 50154586820 (head SHA matches main) is queued. It has 28 jobs: 27 queued and one completed wrapper job. PHP syntax 154660964383, Founder authenticated HTTP/MySQL 154660964506, and Migration 034 isolated MySQL 154660964536 remain queued with no execution steps/logs.
- Responsive QA wrapper 154660964417 completed successfully, but Playwright/Chromium installation and the actual browser verification step were skipped because no approved staging URL was configured. No browser QA pass is claimed.
- HostNin run 50154586791 is pending and returned an empty job list. No FTPS transfer or deployed SHA is verified.
- Repository metadata confirms the connected GitHub identity has repository admin=true, maintain=true and push=true. The available connector does not expose Actions settings or account billing/concurrency allocation. The reason for queued jobs remains unknown; no plan-limit or outage cause is asserted.
- Direct verification attempts for /, /founder/founder.php, and /admin/founder-sources.php were inaccessible through the web verifier. Live origin status and deployed revision remain undetermined.
- PHP 7.0 lint, Founder contract, isolated MySQL migration integration and authenticated Founder HTTP lifecycle have not produced completed successful logs. No local PHP 7.0/MySQL substitute was available.
- Termalin server access remains unavailable because the linked trial has ended; no backup archive or isolated restore proof exists.
- Production Migration 034 remains unapplied; no Production database or file changes were made. Automatic public publication remains disabled.


## 2026-12-18 — PR #91 release-gate continuation (NOT RELEASED)

- Verified `main` remains `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2`.
- PR #91 remains OPEN. Latest PR HEAD: `c041a5581b36d1a10a123ff6ee597aeabc6fead8` (fixes an unescaped shell variable in the deployment smoke contract).
- CI run [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464) for HEAD `dee4b44e7c169d4c24397a715734f83c19844a53` failed: `tests/deployment-smoke-contract.sh:39: state: unbound variable`. PHP syntax lint passed in that job; the shell contract failed.
- Replacement CI run [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) targets `c041a5581b36d1a10a123ff6ee597aeabc6fead8`; it was queued/in progress at report time. No PASS is claimed.
- Codex review for the latest HEAD is NOT VERIFIED; the visible review-state record reports running for this exact HEAD. The earlier P2 thread is outdated, not proof of final review approval.
- Previous deployment [50235946194](https://github.com/mssuf/madokmukto/actions/runs/50235946194) uploaded/read back files but failed live homepage footer/Facebook markup. PR #91 has not been merged, so its OPcache recovery workflow has not been deployed or verified on HostNin.
- Live routes attempted: homepage, index.php, Founder, Contact, Join, Donate, Sitemap, Admin index and Admin Analytics. They were inaccessible to the checking client; mark NOT VERIFIED, not FAIL or PASS.
- Production Admin/RBAC, live Migration 034, real backup archive and restore remain NOT VERIFIED. Isolated CI tests are not production evidence. No production database operation was performed.
- Release status: BLOCKED / NOT RELEASED.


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
