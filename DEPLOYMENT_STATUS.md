# Deployment Status

**Last verified:** 2026-12-15  
**Production URL:** https://madokmuktofoundation.com/  
**Branch:** `main`  
**Commit:** `9d4501ce7380356f1d6cd2e8ab3a88724f4b509b`

## Latest deployment

- HostNin automatic FTP deployment run: [49523658672](https://github.com/mssuf/madokmukto/actions/runs/49523658672) — **success** for documentation merge commit `9d4501c`.
- PHP syntax check run: [49523658813](https://github.com/mssuf/madokmukto/actions/runs/49523658813) — **success**.
- Production availability/security smoke test: [49523865617](https://github.com/mssuf/madokmukto/actions/runs/49523865617) — **success**.
- Scheduled SEO health audit: [49523865516](https://github.com/mssuf/madokmukto/actions/runs/49523865516) — **workflow success**; no PageSpeed score is claimed without its API key.


- HostNin automatic FTP deployment run: [49521633458](https://github.com/mssuf/madokmukto/actions/runs/49521633458) — **success**.
- PHP syntax check run: [49521633591](https://github.com/mssuf/madokmukto/actions/runs/49521633591) — **success**.
- Production availability/security smoke test: [49521882316](https://github.com/mssuf/madokmukto/actions/runs/49521882316) — **success**.
- Scheduled SEO health audit: [49521882528](https://github.com/mssuf/madokmukto/actions/runs/49521882528) — **workflow success**.

## Smoke test evidence

- Homepage HTTP 200.
- Admin login page HTTP 200.
- Unauthenticated Analytics route HTTP 302.
- Contact, Join, Donate, Privacy, Terms and Sitemap routes HTTP 200.
- GeoIP private artifact, sticky header assets, selected Admin authentication behavior, sitemap and robots checks passed.

## Not covered by this deployment evidence

- Authenticated Admin CRUD or role-specific workflows.
- Actual Production database migration state or data integrity.
- Real backup archive and restore.
- Google PageSpeed scores: API key was absent, so mobile audit reported `needs_api_key`.

## Rollback / safety

Use the approved HostNin deployment workflow and repository history for code rollback planning. Do not roll back or alter Production database state automatically. Database migration and recovery operations require a separate verified backup and explicit approval.


## 2026-12-15 — Latest deployment and health evidence

- Current main commit at last repository inspection: `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` (includes PR #27 and PR #26).
- PR #27 deployment for `7e1251b`: HostNin automatic FTP run `49527063818` succeeded; PHP syntax/integration run `49527063868` succeeded.
- An earlier Production smoke run `49527187617` failed on a transient homepage HTTP 401. The subsequent smoke run `49527446029` for the later main commit succeeded. The hosting-side cause of the earlier 401 remains unknown; no authentication bypass was made.
- HostNin deployment run `49527234128` for `1a691d1` succeeded; PHP syntax/integration run `49527234005` and subsequent Production smoke run `49527446029` also succeeded.
- Latest operator Preflight report: 3/4 ready; failure at `canonical locality schema`, reference `3d884d4a2e92`; no database changes.
- PR #28 is open and proposes robust retry handling for transient HTTP errors while retaining strict HTTP 200 checks and safer log output. Not merged/deployed.
- No Production database migration, import, or data mutation was performed.


## Production evidence update — 2026-12-15

- Main commit `1a691d1c96a6ab72b1ea9e8adb351e1d5fa71a15` was deployed by HostNin run `49527234128`; PHP syntax/integration run `49527234005` passed.
- Subsequent Production availability/security smoke run `49527446029` passed. The earlier HTTP 401 in run `49527187617` was transient from the available evidence; its infrastructure cause is not known.
- Latest operator Preflight is 3/4 ready and fails at `canonical locality schema`, reference `3d884d4a2e92`. PR #29 adds read-only stage isolation; CI/review/deployment and a new Production retest are pending.


## 2026-12-18 — Current deployment gate (BLOCKED)

- Current main: `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2`.
- PR #91 latest HEAD: `c041a5581b36d1a10a123ff6ee597aeabc6fead8`; PR remains open and has not been deployed.
- Previous HostNin deployment [50235946194](https://github.com/mssuf/madokmukto/actions/runs/50235946194): FTP upload and FTPS read-back checks passed, but live homepage footer/Facebook markup check failed.
- PR CI [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464) failed in the deployment smoke shell contract; fixed in commit `c041a5581b36d1a10a123ff6ee597aeabc6fead8`. Replacement CI [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) was queued/in progress at report time.
- No post-PR-91 HostNin deployment exists. FTP/FTPS read-back, OPcache state and live homepage markup for corrected HEAD are NOT VERIFIED.
- Homepage, index.php, Founder, Contact, Join, Donate, Sitemap, Admin index and Admin Analytics could not be fetched by the current live-check client; all are NOT VERIFIED.
- Do not mark deployment or Production Release Complete until post-merge workflow and live checks pass.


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
