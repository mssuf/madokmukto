# RED TEAM — Next-Step Execution Register

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Updated:** 2026-12-14  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Mode:** Evidence-led continuation; preserve production and existing features.

## 1. Current verified position

- Production Document Root is already established at the repository/live-root path previously recorded as `/home/sites/14a/3/3f2bbf175b/madokmukto`. Do not recreate it or redirect deployment to the old preview folder.
- `.github/workflows/hostnin-auto-pull.yml` exists on both `main` and `red-team/phase-0-dependency-matrix`.
- Despite its filename, the workflow performs FTPS upload using `SamKirkland/FTP-Deploy-Action@v4.4.0`; it is not a cPanel Git pull/UAPI deployment.
- The workflow is triggered by push to `main` or manual `workflow_dispatch`. It checks PHP 7.0 syntax, a set of source contracts, required GitHub Actions secrets (`FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`), uploads with `server-dir: ./` and `local-dir: ./`, then runs live HTTP smoke checks.
- The workflow deliberately excludes `config/config.php`, `.env*`, uploads, storage, logs, Git metadata and the workflow directory. Keep this preservation boundary.
- The FTP account's home/chroot mapping to the exact Production Document Root has not been verified. The workflow's `./` target must not be assumed to equal the production root.
- GitHub Actions secret values are not readable through repository inspection. Their presence is checked by the workflow at runtime.
- `.cpanel.yml` on `main` is explicitly a no-op message; it is not the active file-copy deployment mechanism.
- PR #8 is still open and Draft, with 443 commits and 109 changed files at the latest inspection. It is not merged.
- Latest-head run #1192 (ID `49266625409`) completed all 26 jobs successfully on `dd0e23af8212a50c4a48dfb6fb84d3369ea85255`, including the expanded Community Data authenticated HTTP/MySQL runtime. The responsive Playwright viewport step was skipped because no approved staging URL was supplied; it is not a browser QA pass.
- No HostNin FTPS workflow execution or successful production deployment has been verified in the inspected run history.

## 2. Ordered next actions

### P0 — Close deployment-target verification without changing hosting

1. Confirm, through a sanitized HostNin panel view or equivalent owner-side confirmation, that the FTPS account's effective upload root maps exactly to `/home/sites/14a/3/3f2bbf175b/madokmukto`.
2. Confirm the three required GitHub Actions secrets are configured, without sharing or displaying their values in chat.
3. Inspect the current live deployment root and preserve the existing `config/config.php`, uploads, storage and runtime data. Do not overwrite or delete them.
4. Do not dispatch the production upload until steps 1–3 are evidenced and the release gates in section 4 pass.

### P1 — Complete current-head engineering verification

1. Re-fetch PR #8, its latest head, changed-file inventory and checks before every substantive change.
2. The complete 26-job CI matrix passed on current head `dd0e23a`; retain this as the latest verified baseline.
3. Extend authenticated tests for Finance receipt/payment-review visibility and Admin record boundaries only after the relevant policy is defined; rerun the full matrix after each code change.
4. Keep responsive Playwright/accessibility browser QA explicitly open until an approved isolated staging target is available. Do not report a skipped test as passed.
5. Review the deployment workflow's PHP compatibility, test coverage, exclusions and live smoke checks against the actual current project files. Change only defects demonstrated by evidence.

### P2 — Continue national access-control readiness

1. Continue the read-only route/action audit for Community records, evidence downloads and Finance receipt access.
2. Build the route → capability → record-scope matrix and verify list, detail, mutation, verification and download paths.
3. Prepare disposable MySQL tests for the Bangladesh locality hierarchy, parent/descendant inheritance, invalid ancestry, unverified locality relationships, exact-scope exceptions and deny-by-default behavior.
4. Obtain a sanitized, read-only production inventory of Admin roles/statuses, locality integrity and applied migrations only through an authorized least-privilege process.
5. Produce a dry-run account impact report before implementing any assignment enforcement.
6. Keep Finance-unit scope separate from Community scope. Do not change production permissions, account assignments or schema during this audit stage.

### P3 — Public Website and Admin completion in parallel

1. Preserve the current working Public Website and Admin System; continue bounded milestones without adding subdomains or unrelated features.
2. Use the existing protected Homepage Builder preview where available; visual layout/CSS changes remain code-owned and require a fresh preview.
3. Keep preview authenticated and permission-gated; do not expose draft revisions publicly.
4. Continue Public Website and Admin regression checks together. Report actual implemented work separately from placeholders and untested behavior.

## 3. Deployment acceptance sequence

Only after the target-root mapping, secrets presence, current-head tests and release checks are evidenced:

1. Confirm the exact commit intended for release and review the full diff.
2. Obtain a verified backup and a restore rehearsal representative of HostNin.
3. Confirm production configuration and runtime data are preserved by the FTPS exclusions.
4. Use the existing HostNin workflow only; do not create a second deployment system or use the no-op `.cpanel.yml` as proof of deployment.
5. Review the workflow's complete job logs, including successful upload and all post-upload smoke checks.
6. Independently verify the live homepage, public routes, Admin login, protected-route redirects, SEO headers and server logs.
7. If any step fails, stop, preserve evidence and use the documented rollback/restore path. Do not claim deployment success from a started or partially completed workflow.

## 4. Release gates that remain open

- Full CI on the latest PR head.
- Responsive and accessibility browser QA in an approved isolated staging environment.
- HostNin FTPS account root mapping to the exact Production Document Root.
- Confirmation that required GitHub Actions secrets are present (values remain private).
- Backup and restore rehearsal representative of the actual hosting environment.
- Authenticated Admin module smoke testing with a dedicated least-privilege test account.
- Live SEO/performance checks and production server-log review.
- National locality and Finance-scope impact inventory, implementation and isolated staging acceptance before any enforcement.

## 5. Non-negotiable preservation boundaries

- No new subdomain, no replacement deployment architecture and no duplicate document root.
- No production database writes, migrations, permission changes or account backfills during read-only audit.
- No deletion/overwrite of production configuration, uploads or runtime data.
- No disabling WAF/ModSecurity or weakening security controls.
- No production merge/deployment until the acceptance evidence is complete. The owner's prior release authorization does not waive these technical gates.
- Do not describe a workflow as successful unless its upload and live verification steps completed successfully.

## 6. Immediate execution target

**Next engineering target:** extend the authenticated Finance receipt/payment-review boundary matrix under an explicitly approved Finance policy; keep the current 26-job CI pass as baseline. In parallel, close the two deployment-specific unknowns (FTPS root mapping and secret presence) and keep Public Website/Admin development moving. Do not pause core development to rebuild hosting infrastructure.


## 7. Public Homepage visual milestone — 2026-12-14

- Re-inspected the current index.php, the existing public stylesheet stack, the authenticated Homepage Builder preview path, and responsive layout overrides before changing presentation.
- Updated assets/css/ui-modernization.css with a CSS-only visual refresh: layered forest-green hero treatment, refined typography and call-to-action hierarchy, improved foundation mark/orbit treatment, clearer impact strip and focus-area cards, consistent section surfaces, and polished footer/contact styling.
- Added explicit tablet/mobile breakpoints, compact-screen button stacking, reduced-motion handling, and retained the existing keyboard focus treatment.
- Bumped the ui-modernization.css cache key in index.php to 20261214-homepage-v1 so browsers request the new stylesheet.
- Preserved PHP content, Bengali/English copy, public routes, Homepage Builder payload application/visibility controls, navigation, existing data, and Admin workflows. No schema or production data changes.
- Code commits: visual CSS 03acec9110f34c83137ddf9d3228b10d64bd909e; cache-key update 734db847c93a40e0aa40e60c82df896d504625a0.
- GitHub Actions run #1194 (ID 49268628360) completed successfully on code head 734db847c93a40e0aa40e60c82df896d504625a0: all 26 jobs succeeded, including PHP lint, Homepage Builder isolated HTTP/MySQL runtime, and all Admin/Public authenticated runtime suites. The responsive browser job completed, but its actual viewport test was skipped because no approved staging URL was configured; screenshots/browser QA are therefore not accepted as passed.
- This is a development-branch milestone only. It has not been deployed to production; no live visual or browser screenshot acceptance is claimed.
- Next: complete CI, review the exact diff, then validate the design through the protected Homepage Builder preview / approved staging browser QA. Continue Admin and release-gate work in parallel; do not merge or deploy while acceptance gates remain open.


## 8. Finance receipt permission regression coverage — 2026-12-14

- Extended tests/finance-http-runtime.php on the development branch with a synthetic private donation receipt.
- Added authenticated role checks: Accounts (existing finance.view capability) can render the receipt; Editor is denied and must not receive donor details; unauthenticated receipt requests redirect to Admin login; Editor is also denied the Finance register.
- This adds regression coverage for the existing centralized role policy only. It does not invent Finance-unit ownership or locality restrictions and does not change production permissions or receipt behavior.
- Commit: 38480ff48163f4e7d8f7b5ed83b6e2d054a3ef6d. Re-fetch verified all new assertions are present.
- PHP syntax workflow #1198 (run ID 49270370939) passed its PHP lint and contract-check job. Remaining parallel MySQL/runtime jobs were still running at the time of this update; Finance HTTP/MySQL runtime result is pending.
- Next: confirm the Finance HTTP/MySQL runtime result; then continue the next approved Admin/Public task and keep the browser QA / deployment gates open until independently verified.


## 9. Private evidence download authorization regression — 2026-12-14

- Extended `tests/community-data-http-runtime.php` on the development branch; no production code, role grants, schema, or data were changed.
- Added direct-route checks that unauthenticated evidence downloads redirect to Admin login and malformed evidence IDs return 404.
- Confirmed successful evidence download is accompanied by the required `development_issue_evidence_downloaded` audit event.
- Strengthened denied-role checks so Editor and Accounts receive HTTP 403 and no private evidence bytes.
- Commit: `a1a8798713c2c23ee90d71e7b83e7836484c9a8c`; re-fetch verified all four assertions are present.
- GitHub Actions run #1200 (ID `49271254700`) completed all 26 jobs successfully, including the Community Data authenticated HTTP/MySQL runtime executing the updated evidence-download tests.
- The responsive browser job completed, but the actual mobile/tablet/desktop viewport test was skipped because no approved staging URL was configured. Responsive browser acceptance remains open.
- Current development PR remains Draft and unmerged. No production deployment or database change was performed.
- Next: continue the bounded Public Website/Admin work; obtain an approved isolated staging target for visual/browser QA and close the separately listed HostNin deployment evidence gates before release.
