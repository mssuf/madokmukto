# CLAUDE.md — Madokmukto Foundation Website

Working guide for Claude (and any other contributor) in this repository.
Read this first, then `NEXT_TASKS.md` and `DEPLOYMENT_STATUS.md`.

## Project

- Site: https://madokmuktofoundation.com
- Repository: `mssuf/madokmukto`, primary branch `main`
- Stack: PHP + MySQL, UTF-8 (`utf8mb4`). Content is bilingual (Bangla + English).
- Parts: Public Website (root `*.php`, `founder/`), Admin System (`admin/`), shared code (`includes/`, `config/`), schema and migrations (`database/`), tests (`tests/`), helper scripts (`scripts/`).
- Hosting: HostNin. Deployment is automated through GitHub Actions (FTPS).

## Hard rules

1. **No secrets in Git or chat.** FTP, database and API credentials live only in GitHub Secrets. Never ask for them, echo them, or write them into files, logs or docs.
2. **No destructive or production database operations** (migration, import, data mutation, restore) without explicit written approval from the owner and independently verified backup/restore evidence.
3. **Migrations 029–034 stay unapplied on Production** until that approval exists. Migrations must be additive and replay-safe.
4. **Deploy only through CI.** Do not upload files to the server by hand and do not bypass the HostNin workflow. Code rollback uses repository history; never roll back the database automatically.
5. **Do not claim success without evidence.** Queued, pending or skipped jobs are not passes. A route smoke test is not proof of full application readiness.
6. **No automatic publication and no external collection** in the Founder Knowledge Hub. Editorial approval is not public publication. Do not invent source URLs or API credentials; do not scrape private or restricted content.
7. **Keep sensitive internals out of docs.** Documentation files in the web root may be publicly reachable. Do not put server paths, hostnames, database names or credentials in them.

## Environment facts

- CI targets **PHP 7.0** syntax. Write PHP 7.0-compatible code (no typed properties, no `??=`, no arrow functions, no `match`).
- Use PDO with prepared statements. When using native prepares, do not reuse the same named placeholder twice in one statement.
- Every state-changing Admin action needs CSRF validation, central RBAC checks and an audit-log write (in the same transaction where data changes).
- Validate all user-supplied URLs (HTTPS only where required) and escape all output.
- `.htaccess` blocks `database/`, `docs/`, `tests/`, `.github/` and sensitive file types. Keep that protection intact when changing it.

## Workflow

1. Re-check the current `main` SHA and the relevant files before changing anything.
2. Work on a branch and open a pull request; do not push unreviewed changes to `main` when a PR is possible.
3. Keep changes small and focused. Show a preview milestone before substantial visual changes.
4. Add or update tests in `tests/` and register new contract tests in the PHP CI workflow and the HostNin deployment gate.
5. Wait for PHP lint, contract tests, MySQL integration jobs and the HostNin run to finish. Read the actual job results.
6. After deployment, verify the live routes and the deployed commit independently.

## Required project documents

Keep these in the repository and update them in the same change as the work they describe:

- `PROJECT_STATUS.md` — current state of the project
- `DEVELOPMENT_ROADMAP.md` — planned phases
- `MASTER_CHANGELOG.md` — what changed and when
- `SECURITY_AUDIT.md` — security findings and status
- `DEPLOYMENT_STATUS.md` — latest deployment and health evidence
- `NEXT_TASKS.md` — prioritized open tasks

Record only verified facts: run IDs, SHAs and dates. State limitations explicitly.

## CI workflows (`.github/workflows`)

- `php-lint.yml` — PHP 7.0 syntax and contract tests
- `database-preflight-ci.yml` — database preflight checks
- `hostnin-auto-pull.yml` — gated FTPS deployment and post-deploy smoke checks
- `production-health.yml` — scheduled availability/security smoke test
- `seo-health.yml` — scheduled SEO audit (PageSpeed needs an API key secret)
- `national-locality-intake-ci.yml`, `national-locality-source-archive.yml` — Bangladesh locality registry work (stage only)
- `update-bangladesh-geoip.yml` — GeoIP data updater

## Current priorities (see `NEXT_TASKS.md` for detail)

- P0: Resolve the GitHub Actions queue so PHP 7.0 lint, Founder contract, Migration 034 MySQL and authenticated HTTP jobs actually run.
- P0: Obtain a verifiable backup archive, checksum/manifest and isolated restore proof before any Production migration request.
- P0: Capture the exact Preflight failure stage (`canonical locality schema`) and fix it without database changes.
- P1: Authenticated Admin CRUD/RBAC integration tests on a disposable database.
- P1: Bangladesh locality registry (source/coverage/license matrix; staging only).
- P2: Mobile-first UX and accessibility review; bilingual content workflow.

## Known open questions

- Both `.cpanel.yml` and `hostnin-auto-pull.yml` exist. Confirm which deployment path is authoritative and remove or document the other.
- `.htaccess` currently denies only `README.md` and `INSTALL.md`. Other root `.md` files (including `SECURITY_AUDIT.md`) are not blocked and may be publicly readable.
