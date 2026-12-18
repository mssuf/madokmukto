# Production QA Report — 2026-12-18

## Overall status: BLOCKED / NOT RELEASED

### Source and review
- Main: `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2`.
- PR #91: OPEN; latest HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8`.
- Codex review for the exact latest HEAD: NOT VERIFIED / pending. The visible review-state record still names the previous HEAD `dee4b44e7c169d4c24397a715734f83c19844a53`.

### CI evidence
- [Run 50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464), HEAD `dee4b44e7c169d4c24397a715734f83c19844a53`: FAIL. The PHP lint step completed, but `tests/deployment-smoke-contract.sh` failed at line 39 with `state: unbound variable`.
- Fix commit: `c041a5581b36d1a10a123ff6ee597aeabc6fead8`, escaping the shell variable so the grep checks the literal `$state` text.
- [Run 50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955), HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8`: QUEUED/IN PROGRESS at report time; no final result claimed.

### Deployment and routes
- Previous HostNin deployment [50235946194](https://github.com/mssuf/madokmukto/actions/runs/50235946194) uploaded files and passed FTP/FTPS read-back checks, but failed live homepage footer/Facebook markup verification.
- PR #91 has not merged. Its updated OPcache probe has not been deployed or verified on HostNin.
- Homepage, `/index.php`, Founder, Contact, Join/Volunteer, Donate, Sitemap, Admin index and Admin Analytics were attempted through the available live-check client but were inaccessible. Each is **NOT VERIFIED**, not PASS or FAIL.
- Production Admin authentication/RBAC, live Migration 034, real backup archive and restore: **NOT VERIFIED**. Isolated CI tests do not prove production runtime.

### Safety and database
- No production database mutation was performed.
- No destructive production database operation is authorized without explicit approval.

### Release decision
- Do not merge PR #91 until all required CI checks pass and Codex review for the exact latest HEAD is final with no unresolved findings.
- Do not declare Production Release Complete until the post-merge HostNin deployment, OPcache state, FTPS read-back, live homepage markup and required routes are verified.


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
