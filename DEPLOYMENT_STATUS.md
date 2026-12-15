# Deployment Status

**Last verified:** 2026-12-15  
**Production URL:** https://madokmuktofoundation.com/  
**Branch:** `main`  
**Commit:** `4df3c591daabacaf2febaa0d136c3f0cf84ee950`

## Latest deployment

- HostNin automatic FTP deployment run: [49525439410](https://github.com/mssuf/madokmukto/actions/runs/49525439410) — **success** for commit `4df3c59`.
- PHP syntax and integration workflow: [49525439365](https://github.com/mssuf/madokmukto/actions/runs/49525439365) — **success, 26/26 jobs**.
- Production availability/security smoke test: [49525612963](https://github.com/mssuf/madokmukto/actions/runs/49525612963) — **success** for commit `4df3c59`.

## Smoke test evidence

The latest automated Production smoke test completed successfully. The workflow's established checks cover:
- Homepage and public route availability.
- Admin login route availability and unauthenticated protected-route redirect behavior.
- Selected security headers and asset access restrictions.
- Sitemap and robots checks.
- GeoIP private artifact access restrictions.

See the linked workflow run for the authoritative job result and detailed step output.

## CI evidence

All 26 jobs in the PHP syntax/integration workflow passed, including disposable authenticated HTTP/MySQL runtime coverage for multiple Admin modules. The responsive browser viewport-check step was skipped because `RESPONSIVE_QA_BASE_URL` was not configured; no responsive viewport result is claimed. These are CI test-environment results, not authenticated Production CRUD acceptance evidence.

## Not covered by this deployment evidence

- Authenticated Production Admin CRUD or role-specific workflows.
- Actual Production database migration state or data integrity.
- Fresh authenticated Production Database Preflight after PR #24.
- Real backup archive and restore.
- Google PageSpeed scores unless its API key is configured.

## Rollback / safety

Use the approved HostNin deployment workflow and repository history for code rollback planning. Do not roll back or alter Production database state automatically. Database migration and recovery operations require a separate verified backup and explicit approval.
