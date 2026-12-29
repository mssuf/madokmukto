# Render Preview Environment

This branch is reserved for the Madokmukto Foundation development preview on Render.

- Branch: `render-preview`
- Intended service: `madokmukto-preview`
- Runtime: PHP 8.3 + Apache in Docker
- Health endpoint: `/health.php`
- Production hosting remains the existing HostNin deployment from `main`.

## Data isolation requirements

The preview must never use the Production HostNin MySQL database or Production credentials. The repository's public config template contains Production connection metadata and is not a safe Preview configuration.

Before enabling the application, provision a separate, empty Preview MySQL database and configure all five credentials in Render as private environment variables: `MADOKMUKTO_PREVIEW_DB_HOST`, `MADOKMUKTO_PREVIEW_DB_NAME`, `MADOKMUKTO_PREVIEW_DB_USER`, `MADOKMUKTO_PREVIEW_DB_PASSWORD`, and `MADOKMUKTO_PREVIEW_DB_CHARSET` (normally `utf8mb4`). If the provider assigns a non-default TCP port, also set the optional `MADOKMUKTO_PREVIEW_DB_PORT`. Set `MADOKMUKTO_PREVIEW_MODE=1` to enable the isolated Preview connection path and its narrowly scoped bootstrap. The Preview connection layer reads the Preview variables only when Preview mode is explicitly enabled; it does not load the local Production config file in that mode. Do not commit `config/config.php`, credentials, production exports, or personal/member data. Never use the Production database host/name/user/password for Preview.

## Required schema initialization (before full application testing)

The automatic Preview bootstrap is intentionally limited. It creates/seeds only `site_settings`, `site_menu_items`, and `admin_login_limits`; it does **not** create the core application schema, administrator accounts, member records, or the complete set of feature tables.

For a fresh, empty Preview database:

1. Confirm the database is a dedicated Preview database and that the configured host/name identify only that database.
2. Import `database/schema.sql` into that Preview database to create the initial application schema.
3. Review the files under `database/migrations/` against the schema version and apply the required migrations in their documented order using the project's supported database-update process. Do not blindly replay migrations against a database that already contains tables or data.
4. Create a Preview-only administrator using the supported first-admin setup process, if that process is available and secured for the Preview environment. Never copy Production administrator credentials or personal/member/finance data.
5. Only after schema and migration completion, verify Admin login and each database-backed feature with synthetic Preview data.

Do not treat the Preview service as application-ready until these steps are complete. If the Render environment does not provide a safe way to import the schema and apply migrations, keep the Preview limited to health checks and source-level validation until an authorized operator completes setup.

The Render health endpoint intentionally checks only that the PHP web process responds. A healthy endpoint does not certify database connectivity, schema readiness, Admin login, or full application readiness.

## Initial setup

The Dockerfile installs the PHP extensions used by the application and enables Apache rewrite/header modules. Configure the Render Web Service to use this branch, Docker runtime, and `/health.php` health check.

## Safety

Do not attach a custom Production domain, do not import Production member/volunteer/finance data, and do not change the HostNin Production deployment workflow from this branch.
