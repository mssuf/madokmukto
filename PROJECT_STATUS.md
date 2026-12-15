# Madokmukto Foundation — Project Status

**Last verified:** 2026-12-15  
**Repository:** `mssuf/madokmukto`  
**Production:** https://madokmuktofoundation.com/  
**Default branch:** `main`  
**Verified main commit:** `4df3c591daabacaf2febaa0d136c3f0cf84ee950`

## Current state

- PHP/MySQL foundation with UTF-8 support and modular public/admin areas.
- Public homepage, contact, volunteer join, donation information, privacy, terms and sitemap routes responded in the latest Production smoke test.
- Admin login route responds; unauthenticated protected Analytics route redirects to login.
- Local Bangladesh-only DB-IP Lite GeoIP lookup is designed to process the direct peer IP transiently and retain only coarse country/region/city labels. It does not trust forwarded IP headers and does not store raw visitor IPs in the analytics location table.
- GeoIP binary and version artifacts are blocked from direct public HTTP access.
- CI, PHP syntax checks, HostNin FTP deployment, Production smoke test and scheduled SEO workflow are enabled.

## Latest verified release — 2026-12-15

- PR #24 merged to `main`; merge commit: `4df3c591daabacaf2febaa0d136c3f0cf84ee950`.
- HostNin automatic FTP deployment run [49525439410](https://github.com/mssuf/madokmukto/actions/runs/49525439410) succeeded.
- PHP syntax and integration workflow [49525439365](https://github.com/mssuf/madokmukto/actions/runs/49525439365) succeeded across all 26 jobs, including authenticated Admin/MySQL module tests. The responsive browser viewport-check step was skipped because `RESPONSIVE_QA_BASE_URL` was not configured; no responsive viewport result is claimed.
- Production availability/security smoke test [49525612963](https://github.com/mssuf/madokmukto/actions/runs/49525612963) succeeded.

## Important operational limitations

- Production DB migrations 029–033 have **not** been confirmed applied. Do not assume schema changes are live.
- Migration 029/030/031 are protected by a server-side configuration gate. The gate is disabled by default; do not enable it without independently verified encrypted backup archive, SHA-256 evidence, isolated restore proof and explicit migration approval.
- Backup Operations metadata is not evidence that an actual backup archive exists or can be restored.
- The last operator-provided authenticated Production preflight report failed at `initial application schema` (reference `12bf7a74a8ea`). PR #24 deployed a read-only consolidated metadata inventory query with finer diagnostic stages. **A fresh Production preflight result is still required; root cause and resolution are not confirmed.**
- Latest smoke tests do not prove authenticated Production Admin CRUD, full RBAC, finance integrity, or database migration state. CI integration tests run in disposable test environments.
- Google PageSpeed mobile scores remain unavailable unless `PAGESPEED_API_KEY` is configured.

## Current production confidence

Public route availability and selected security/asset checks: **verified by automated smoke test for commit 4df3c59**.  
Repository CI and disposable authenticated module integrations: **26/26 jobs passed**.  
Authenticated Production Admin workflows and live DB migration state: **not yet verified**.  
Production Database Preflight after PR #24: **operator retest pending**.  
Nationwide village/mouza/ward dataset completeness: **not yet verified**.

## Working rules

Follow the repository's Master Development Command: inspect before changing, preserve working features, use PR-based changes, test before merge, deploy only through the approved GitHub Actions workflow, and never claim unverified production or database state.
