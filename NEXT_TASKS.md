# Next Tasks

Updated: 2026-12-15  
Baseline: `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## P0 — Confirm Preflight diagnosis
- [x] Confirm latest authenticated Production Preflight report: 3/4 checks ready; DB connection, 11 required base tables and `community_localities` exist; failure at `canonical locality schema`, reference `3d884d4a2e92`; no database changes.
- [x] Merge/deploy PR #27's single-query base-schema diagnostic; Production progressed beyond the initial schema stage.
- [ ] Complete CI/review for the canonical-locality diagnostic refinement, deploy safely, then capture a fresh exact failure stage/reference.
- [ ] If approved private hosting logs are available, correlate the new reference without exposing credentials or database names.

## P0 — Backup and migration safety
- [ ] Specify actual backup archive format, encryption-at-rest, checksum manifest and retention policy.
- [ ] Implement/verify backup creation and isolated restore in a non-production test environment.
- [ ] Keep Migration 029/030/031 gate disabled until evidence and explicit approval are recorded.
- [ ] Do not run migrations 029–033 against Production without separate approval.

## P1 — Admin assurance
- [ ] Add authenticated CRUD and granular RBAC integration tests using disposable CI database/users.
- [ ] Verify CSRF/session and upload protections for each Admin module.
- [ ] Add audit-log and finance integrity regression cases.

## P1 — Bangladesh locality registry
- [ ] Build a documented source/coverage/license matrix.
- [ ] Validate candidate datasets and hierarchical parent links.
- [ ] Stage only; no canonical Production import until review and approval.

## P2 — Public website and dashboard
- [ ] Perform mobile-first UX/accessibility review of homepage and key public journeys.
- [ ] Produce a small preview milestone before substantial visual changes.
- [ ] Improve bilingual content and Admin content-management workflows.

## P2 — Automation
- [ ] Make PageSpeed audit status explicit when API key is missing and document secret setup without exposing it.
- [ ] Keep scheduled health, SEO and GeoIP updater workflows monitored.
- [ ] Add authenticated acceptance workflow in a disposable environment.

## Guardrails
- No secrets in Git.
- No direct Production DB mutation, migration, import or destructive operation without explicit approval.
- Do not describe a route smoke test as proof of complete application readiness.


## P0 — Current Production Preflight (2026-12-15)
- [x] Confirm latest operator report: 3/4 checks ready; DB connection, 11 required base tables and `community_localities` exist; failure at `canonical locality schema`, reference `3d884d4a2e92`; no DB changes.
- [x] Merge/deploy PR #27's consolidated base-schema inventory; Production retest advanced beyond the initial schema stage.
- [ ] Complete CI/review for the canonical-locality diagnostic refinement, deploy only after required checks pass, then capture a fresh exact failure stage/reference.
- [ ] Determine hosting-side exception through approved private logs if available; do not request credentials or expose DB names.
- [ ] Verify final HostNin deployment result for main commit `1a691d1`.
- [ ] Resolve PR #28 smoke-test retry/logging improvement through CI and review; keep HTTP 200 assertion strict.
- [ ] Resolve PR #25 documentation PR or supersede it with the consolidated documentation update.
- [ ] Keep Migration 029–033 disabled/unapplied until separate approval and independently verified backup/restore evidence.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.

## Founder Knowledge Hub — Phase 2 continuation (2026-12-18)

### Verified repository baseline
- [x] Re-verified current `main` tree and the existing `founder/` implementation; no duplicate founder page/assets created.
- [x] Confirmed the profile page uses the approved bilingual profile data and emits Person, NGO and ProfilePage JSON-LD.
- [x] Confirmed canonical URL and description metadata are present.
- [x] Confirmed `sitemap.php` already includes `/founder/founder.php`; `robots.txt` points to the dynamic sitemap.
- [x] Confirmed founder profile is intentionally excluded from the header menu and linked in footer navigation.
- [x] Added `tests/founder-profile-contract.php` to validate bilingual JSON-LD, approved profile facts, sitemap/menu integration and safe collection policy.
- [x] Added the founder contract to PHP CI and the HostNin deployment gate.
- [x] Added `founder/**` and the founder contract to SEO workflow path filters.

### Remaining P0/P1 work
- [ ] Wait for and inspect PHP CI, SEO workflow and HostNin deployment workflow for the latest main commit; do not infer success from queued/pending status.
- [ ] Execute PHP 7.0 syntax and founder contract tests in GitHub Actions; local runtime was not used as a substitute for the configured PHP 7.0 runner.
- [ ] Perform live HTTP verification of `/founder/founder.php`, JSON-LD, canonical metadata and sitemap entry after deployment.
- [ ] Obtain exact organization-authorized official public URLs for Foundation social accounts and any founder profile explicitly approved for association. Until then, keep `same_as` and source registry empty.
- [ ] After approved URLs and platform API/feed access are supplied, implement platform-compliant source adapters, private provenance storage, deduplication, review queue, editor decisions, correction/takedown history and scheduled collection.
- [ ] Design and test the database migration and Admin RBAC integration for source review in isolated CI before requesting production migration approval.
- [ ] Keep automatic publication disabled. No collection adapter may scrape private or restricted content or bypass platform controls.

### Explicit limitations
- Social-source collection is not active; no official account URLs or API authorization were supplied.
- Google indexing and Google AI visibility cannot be guaranteed.
- HostNin deployment and live founder route are not yet verified for the latest commits.
- Production database has not been modified.


## Founder Knowledge Hub — Phase 2B implementation (2026-12-18)

### Repository implementation
- [x] Re-verified main baseline before changes: `a19ee38c24ef0ff868452ae8bc2927837cf65a99`.
- [x] Added additive Migration 034 for `founder_sources` and `founder_source_items`, with unique URL and normalized-hash constraints.
- [x] Added Admin route `admin/founder-sources.php` with authenticated source add/edit/verify/disable/soft-remove controls.
- [x] Added editorial intake and review actions: approve, reject, correct and takedown.
- [x] Added HTTPS URL validation, CSRF checks, central RBAC and required audit writes in a transaction.
- [x] Added permission-aware Admin navigation entry.
- [x] Added source management and Migration 034 safety contract tests; added to PHP CI and HostNin deployment gates.
- [x] Extended central permission and route authorization contract coverage.
- [ ] Verify latest PHP 7.0 Actions run and all contract tests; do not treat queued status as success.
- [ ] Apply Migration 034 only after independently verified backup/restore evidence and explicit production approval.
- [ ] Perform authenticated disposable-MySQL integration tests for source lifecycle, deduplication and editorial workflow.
- [ ] Add platform-compliant RSS/API collector adapters only after exact source URLs, ownership authorization and feed/API access are provided.
- [ ] Verify latest HostNin deployment and live `/admin/founder-sources.php` route after migration and deployment.
- [ ] Add public display/publishing integration only after an explicit editorial publishing policy is approved; approval in the queue is not automatic publication.

### Phase 2B limitations
- No production database migration was run.
- No source URL or API credentials were invented; no automated network collector is active.
- Current Admin module stores and reviews manually submitted source metadata/summaries only after Migration 034 exists.
- Live production route and HostNin deployment remain unverified.


## Founder Knowledge Hub — Phase 2C verification checkpoint (2026-12-18)

- [x] Re-checked `main`: latest verified SHA at checkpoint was `4c1dec9a1bb5b23b3bcd371ddecc4adbd5c0b10c`, matching the supplied Phase 2C baseline.
- [x] Confirmed Founder source-management and Migration 034 contract steps are present in the PHP CI and HostNin deployment workflows.
- [ ] GitHub Actions run `50151380067` (PHP syntax check) was still queued; no PHP 7.0 lint or Founder contract result is claimed.
- [ ] GitHub Actions run `50151380194` (HostNin automatic FTP deployment) was pending; no deployment success is claimed.
- [ ] Isolated Migration 034 MySQL execution/replay, uniqueness, authenticated Admin lifecycle, audit and rollback tests remain unexecuted. The current local runner has PHP 8.4 but no MySQL client/server or Docker; PHP 7.0 is not available locally.
- [ ] Responsive browser job completed, but actual site checks were skipped because the approved QA base URL was not configured.
- [ ] Live founder/Admin routes could not be independently fetched through the available verification channel; hosting status remains unconfirmed.
- [ ] Obtain and review verifiable backup plus restore evidence before requesting any Production migration approval. Migration 034 remains unapplied.
- [ ] No automatic publication or network collection is enabled. Authorized public source URLs and RSS/API permissions are still required before adapter work.


## Founder Knowledge Hub — Phase 2C retry update (2026-12-18)

- [x] Re-verified baseline before work: `2f1f50fce20b7437cc358a75f863ad5de1d9bdf3` was the latest `main` head.
- [x] Added `tests/founder-knowledge-hub-mysql-integration.php` for disposable MySQL fresh apply/replay, duplicate source URL, duplicate canonical URL, duplicate normalized hash, verified-disabled source reactivation, soft-remove non-reactivation and transaction rollback.
- [x] Added a dedicated MySQL 8.0 service job to PHP Actions for Migration 034 integration.
- [x] Extended Founder source contract coverage to assert verified-source activation/reactivation behavior.
- [ ] Latest PHP Actions run `50152159575` is queued; Founder MySQL integration job `154652410001` is queued. No test result is yet confirmed.
- [ ] PHP 7.0 syntax and Founder contract results remain pending until run completion.
- [ ] HostNin run `50152159626` is pending; live Admin route verification remains unconfirmed.
- [ ] Review backup/restore evidence before any Production migration request. Migration 034 remains unapplied to Production.
- [ ] Authenticated Admin HTTP lifecycle/RBAC/CSRF/audit execution remains a separate runtime QA requirement; static contract tests and schema-level MySQL tests do not prove it.
- [ ] Automated collection remains disabled pending exact organization-authorized source URLs and feed/API permissions.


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


## Founder Knowledge Hub — Phase 2C runner recovery checkpoint (2026-12-18)

- [x] Re-verified latest main SHA: `5c51e04857776b5e7e25828a90868855de3aa90e`.
- [x] Re-checked PHP workflow run `50153171386`: 28 jobs listed; 27 remain queued, including PHP lint `154655960468`, Founder authenticated HTTP `154655960823`, and Migration 034 MySQL `154655961057`. These jobs have no assigned runner (`runner_id=0`, empty runner name); no test logs or pass conclusions exist.
- [x] Responsive QA job `154655961016` reports success, but Playwright/browser execution steps were skipped; do not count it as browser QA.
- [x] HostNin run `50153171355` is completed with conclusion `cancelled`; no job records exist. Deployment is not verified.
- [x] Confirmed workflow configuration requests PHP 7.0 lint and Founder/Migration 034 contract gates; HostNin workflow includes PHP 7.0 preflight, contract gates, required FTP secrets, FTPS upload and post-deploy smoke checks. Configuration is not execution evidence.
- [ ] Resolve GitHub Actions runner assignment/scheduling; exact infrastructure cause is not exposed by available run/job metadata.
- [ ] Run PHP 7.0 lint, Founder source contract, Migration 034 isolated MySQL fresh apply/replay/uniqueness/rollback, and authenticated Founder HTTP lifecycle; capture logs and conclusions.
- [ ] Obtain a successful HostNin run and verify deployed commit plus independent live routes.
- [ ] Obtain an actual backup archive, checksum/manifest and successful isolated restore evidence.
- [ ] Keep Production Migration 034 unapplied until explicit approval and backup/restore proof. Keep automatic publication disabled.
- Live homepage, Admin Founder Sources route and public Founder route were inaccessible through the available web verification channel; this is not proof of origin outage or deployment state.
\n\n## P0 — Phase 2C runner and backup access re-check (2026-12-18)\n- [x] Rechecked latest main: `e5766c6dc8c5b7042161ce6f138035e0f283590d`.\n- [x] Latest PHP run `50153956055` has 28 jobs; PHP syntax `154658734253`, Founder HTTP `154658734605`, and Migration 034 MySQL `154658734697` remain queued with runner_id 0 and no execution logs.\n- [x] Responsive QA job `154658734684` completed but actual Playwright/browser checks were skipped.\n- [x] HostNin run `50153956043` remains pending with zero jobs; deployment is not verified.\n- [ ] Diagnose repository/account Actions concurrency or runner assignment through an authorized GitHub settings/billing view; current connector cannot read those administrative endpoints. GitHub public status currently reports Actions operational, so no active global outage is established.\n- [ ] Run PHP 7.0 lint, Founder contract, isolated Migration 034 MySQL integration, and authenticated Founder HTTP lifecycle after jobs are assigned.\n- [ ] Verify exact deployed SHA and live routes after a successful HostNin run.\n- [ ] Restore backup access and obtain a verifiable archive plus isolated restore evidence. Termalin access is currently unavailable because the linked trial ended.\n- Live routes remain inaccessible through the available web verifier. Production Migration 034 remains unapplied; no Production database change was made. Automatic public publication remains disabled.\n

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


## P0 — Phase 2C later execution re-check (2026-12-18)

- [x] Re-verified main: a2e918771cca6a2c001b0400b5fbe7c38849022e remains current.
- [x] New PHP workflow run 50154586820 targets this exact SHA and remains queued. Its job list contains 28 jobs: 27 queued and one completed wrapper job.
- [x] PHP syntax job 154660964383, Founder authenticated HTTP/MySQL job 154660964506, and Migration 034 isolated MySQL job 154660964536 remain queued without execution steps or logs.
- [x] Responsive QA wrapper 154660964417 completed, but Playwright/Chromium installation and actual browser verification were skipped because no approved staging URL was configured. This is not a browser QA pass.
- [x] HostNin run 50154586791 targets the same SHA and remains pending; its job list is empty. No FTPS transfer or deployed SHA is verified.
- [ ] Obtain GitHub Actions plan/billing/concurrency evidence from an authorized account settings view. The current connector cannot read the Actions permissions/settings or account billing/concurrency evidence; no queue cause is established.
- [ ] Complete PHP 7.0 lint, Founder source contract, Migration 034 isolated MySQL integration and authenticated Founder HTTP lifecycle only after a runner executes the jobs and successful logs are available.
- [ ] Verify the three live routes and exact deployed SHA after a confirmed HostNin deployment. Current web verifier cannot access the homepage, /founder/founder.php, or /admin/founder-sources.php; origin status remains undetermined.
- [ ] Restore authorized Termalin server access; only then inspect backup archives and perform an isolated restore. No archive or restore proof is available.
- Production Migration 034 remains unapplied. No Production database/file changes were made. Automatic public publication remains disabled.

## 2026-12-19 — Current mandatory continuation

### P0 — Migration 030 PR consolidation
- [ ] Verify all jobs for PR #108 exact HEAD 99bd0b82d8bfd58aaf269c52d698d30f1b740896.
- [ ] Inspect full diff and latest review threads on the consolidated PR targeting main.
- [ ] Resolve every current finding; keep Draft until CI and independent review pass.
- [ ] Only after verified merge, close/supersede PR #107 if its remaining diff is redundant. Do not merge either PR on stale CI.

### P0 — Production database safety
- [ ] Obtain fresh authenticated Production Database Preflight evidence.
- [ ] Verify actual backup archive, checksum and isolated restore; backup metadata is insufficient.
- [ ] Keep high-risk locality migrations disabled until explicit approval and recovery evidence exist.
- [ ] Do not apply Migration 030 or import locality candidates in this session without separate explicit approval.

### P1 — Security policy and Scorecard
- [ ] Complete independent review of PR #109 head 9c24cf9b119542c5285ca5f2296cc72976fd6c3d.
- [ ] Merge only after review; then verify default-branch Scorecard execution, SARIF handling and published result.
- [ ] Confirm and, with authorization, enable main branch protection and required reviews.

### P1 — SEO and production discrepancy
- [ ] Inspect final attempt-2 result for workflow run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510).
- [ ] Reconcile the audit's homepage HTTP 403 with the same-commit production-health HTTP 200. Do not weaken the HTTP 200 assertion or assume a WAF cause without evidence.
- [ ] Verify sitemap, robots, canonical and page-level responses after the discrepancy is resolved.

### P2 — Product modules and experience
- [ ] Continue authenticated Admin module acceptance tests and identify the next module without verified runtime evidence.
- [ ] Continue national locality source/provenance validation and staged import preview; no canonical Production write.
- [ ] Continue Public Website, User Panel and distinct Founder Profile improvements after current release gates are reconciled.

### Session evidence boundary
- [ ] Keep GitHub CI, HostNin deployment, remote read-back, HTTP smoke, Production database state and backup/restore evidence as separate statuses.
- [ ] Update this file again when the pending PR #108 and SEO rerun results are final.

### SEO verification addendum — 2026-12-19
- [x] Rerun and inspect SEO audit attempt 2: run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510) passed homepage, robots, sitemap and all 9 canonical/HTTP checks.
- [ ] Monitor subsequent scheduled/deployment-triggered SEO runs for recurrence of the one-off HTTP 403; do not weaken the expected status or infer a WAF cause without evidence.

### Migration 030 exact-head addendum — 2026-12-19
- [ ] Verify PHP syntax run [50395829822](https://github.com/mssuf/madokmukto/actions/runs/50395829822) and Database Preflight run [50395829912](https://github.com/mssuf/madokmukto/actions/runs/50395829912) for exact HEAD b63d9e77957dea385bde6457bc2a4bd59acad0b1.
- [ ] Complete independent code/security review on that same exact head. Do not reuse review or CI evidence from 99bd0b8.
- [ ] Keep PR #108 Draft and unmerged until all current gates pass.

### Updated exact-head gates — 2026-12-19
- [ ] PR #108: wait for PHP syntax/integration run [50395829822](https://github.com/mssuf/madokmukto/actions/runs/50395829822) to complete for b63d9e77957dea385bde6457bc2a4bd59acad0b1; Database Preflight run [50395829912](https://github.com/mssuf/madokmukto/actions/runs/50395829912) has passed.
- [ ] PR #109: wait for PHP CI run [50396016914](https://github.com/mssuf/madokmukto/actions/runs/50396016914) and independent review for current head 2d3cb4ae08402dd9b81fad4ad696bf7cb5ae6402. Do not reuse 9c24cf9 CI/review evidence for the new head.
