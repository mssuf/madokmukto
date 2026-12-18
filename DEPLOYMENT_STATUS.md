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

## 2026-12-19 — Latest main deployment evidence

- Main HEAD: 52ba1a38e61cf1c557bd8306fdca14e74f315044.
- PHP syntax workflow [50338393281](https://github.com/mssuf/madokmukto/actions/runs/50338393281): success.
- HostNin automatic deployment [50338393832](https://github.com/mssuf/madokmukto/actions/runs/50338393832): success. Job steps included strict FTPS supervisor preflight, upload, remote entrypoint read-back and live document-root mapping.
- Production availability/security smoke [50338614381](https://github.com/mssuf/madokmukto/actions/runs/50338614381): success; homepage and selected public routes returned HTTP 200, Admin login was available, and unauthenticated protected Admin access redirected to login.
- SEO live audit [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510) attempt 1: failure on homepage HTTP 403. Attempt 2 was rerun and its final conclusion must be checked. The production-health check for the same main commit passed HTTP 200; the cause of the discrepancy is not established.
- These deployment results apply only to the verified main commit. PR #108 and PR #109 changes have not been deployed.
- No Production database migration or national locality import was executed. Migration state, backup archive existence and isolated restore remain separately unverified.

### SEO audit retry result — 2026-12-19

- Run [50338614510](https://github.com/mssuf/madokmukto/actions/runs/50338614510) attempt 2: **success**.
- Homepage verification, canonical/hreflang metadata, mobile viewport, organization JSON-LD, robots rules, Admin login redirect/noindex header, sitemap XML and all 9 sitemap URL HTTP 200/canonical checks passed.
- The attempt-1 HTTP 403 did not recur. Its underlying cause remains undetermined; retain strict HTTP checks and monitor future runs.
