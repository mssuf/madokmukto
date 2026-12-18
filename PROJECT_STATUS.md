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

## 2026-12-19 — Live GitHub reconciliation

- Latest verified main HEAD: 52ba1a38e61cf1c557bd8306fdca14e74f315044. The latest main commit adds paginated public/Admin locality-picker behavior.
- For this exact main HEAD, PHP syntax workflow run [50338393281](https://github.com/mssuf/madokmukto/actions/runs/50338393281) passed; HostNin deployment run [50338393832](https://github.com/mssuf/madokmukto/actions/runs/50338393832) passed; production availability/security smoke run [50338614381](https://github.com/mssuf/madokmukto/actions/runs/50338614381) passed.
- Deployment job evidence includes FTPS preflight, approved file upload, remote entrypoint read-back, live document-root mapping, homepage probe, public-route checks and Admin login availability. This does not prove database migration state or authenticated business workflows on Production.
- SEO live-audit run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510) attempt 1 failed because its homepage request received HTTP 403. The independent production-health run for the same main HEAD received HTTP 200 for the homepage and selected public routes. Attempt 2 was started; its final result must be checked before classifying the discrepancy as transient or WAF/scanner-specific.
- PR #107 remains open at cfdfa94f5c4e699903a8040704907882008bc655; its two relevant CI workflows passed, but an exact unique-index-width review finding remained unresolved on that head.
- PR #108 is a Draft consolidated PR now targeting main. Its current head is 99bd0b82d8bfd58aaf269c52d698d30f1b740896; PHP syntax and Database Preflight CI were triggered for this exact head and must pass before review/merge.
- PR #109 remains open at 9c24cf9b119542c5285ca5f2296cc72976fd6c3d. Its 28-job pull-request CI run [50394990169](https://github.com/mssuf/madokmukto/actions/runs/50394990169) completed successfully. This does not mean the Scorecard workflow has run: it is configured for default-branch events, and no published Scorecard result is available yet.
- SECURITY.md and the corrected Scorecard workflow exist on PR #109, not on main.
- The branch listing reported main as not protected. The dedicated branch-protection endpoint was not readable by the current integration; verify protection settings in GitHub before treating them as enforced.
- No PR was merged in this verification session. No Production database migration or data import was executed.

### SEO rerun verification addendum — 2026-12-19

- SEO audit run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510) attempt 2 completed successfully. The live homepage, robots.txt and sitemap returned expected responses; sitemap XML contained 9 unique HTTPS URLs and every listed page returned HTTP 200 with a matching canonical URL.
- The attempt-1 homepage HTTP 403 was not reproduced on attempt 2. The available evidence supports a transient/inconsistent response, but does not identify its underlying cause. Preserve strict checks and monitor for recurrence.
- The PageSpeed job completed successfully, but no Lighthouse score is claimed without a verified score artifact/result.

### Migration 030 exact primary-key shape addendum — 2026-12-19

- PR #108 now has current HEAD `b63d9e77957dea385bde6457bc2a4bd59acad0b1`.
- Added exact single-column PRIMARY KEY validation for both Migration 030 staging tables. A composite primary key is no longer accepted as equivalent to the migration's declared PRIMARY KEY(id).
- New exact-HEAD PHP syntax run [50395829822](https://github.com/mssuf/madokmukto/actions/runs/50395829822) and Database Preflight safety run [50395829912](https://github.com/mssuf/madokmukto/actions/runs/50395829912) are queued. The earlier successful runs were for previous HEAD 99bd0b8 and are stale for this revision.
- Keep PR #108 Draft and unmerged until both new runs and the exact-HEAD independent review complete.

### Current exact-head CI addendum — 2026-12-19

- PR #108 current head is b63d9e77957dea385bde6457bc2a4bd59acad0b1. Database Preflight safety run [50395829912](https://github.com/mssuf/madokmukto/actions/runs/50395829912) passed; full PHP syntax/integration run [50395829822](https://github.com/mssuf/madokmukto/actions/runs/50395829822) is still running. Earlier green runs for 99bd0b8 do not replace exact-head validation.
- PR #109 current head is 2d3cb4ae08402dd9b81fad4ad696bf7cb5ae6402. Its SECURITY.md now links the repository maintainer profile as a fallback contact route and instructs reporters not to publish vulnerability details if private reporting is unavailable. New PHP CI run [50396016914](https://github.com/mssuf/madokmukto/actions/runs/50396016914) is queued; the previous 28-job success was for the prior head 9c24cf9 and is not current evidence.
- Both PRs remain unmerged. PR #108 remains Draft. PR #109 independent review is pending on its updated head.
