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
- PR #8 is still open and Draft, with 439 commits and 107 changed files at the last inspection. It is not merged.
- Latest-head run #1188 (ID `49263184951`) passed PHP syntax only. The last recorded 26-job full CI run #1186 was on an older commit; responsive Playwright was skipped because no approved staging URL was available.
- No HostNin FTPS workflow execution or successful production deployment has been verified in the inspected run history.

## 2. Ordered next actions

### P0 — Close deployment-target verification without changing hosting

1. Confirm, through a sanitized HostNin panel view or equivalent owner-side confirmation, that the FTPS account's effective upload root maps exactly to `/home/sites/14a/3/3f2bbf175b/madokmukto`.
2. Confirm the three required GitHub Actions secrets are configured, without sharing or displaying their values in chat.
3. Inspect the current live deployment root and preserve the existing `config/config.php`, uploads, storage and runtime data. Do not overwrite or delete them.
4. Do not dispatch the production upload until steps 1–3 are evidenced and the release gates in section 4 pass.

### P1 — Complete current-head engineering verification

1. Re-fetch PR #8, its latest head, changed-file inventory and checks before every substantive change.
2. Run the complete CI/test matrix against the current PR head; PHP lint alone is insufficient.
3. Resolve any failing tests and re-run the complete matrix on the resulting head.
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

**Next engineering target:** complete current-head full CI and route-to-permission-to-record-scope audit while independently closing the two deployment-specific unknowns (FTPS root mapping and secret presence). Keep Public Website and Admin development moving in parallel. Do not pause core development to rebuild hosting infrastructure.
