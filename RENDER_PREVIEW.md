# Render Preview Environment

This branch is reserved for the Madokmukto Foundation development preview on Render.

- Branch: `render-preview`
- Intended service: `madokmukto-preview`
- Runtime: PHP 8.3 + Apache in Docker
- Health endpoint: `/health.php`
- Production hosting remains the existing HostNin deployment from `main`.

## Data isolation requirements

The preview must never use the Production HostNin MySQL database or Production credentials. The repository's public config template contains Production connection metadata and is not a safe Preview configuration.

Before enabling the full application, provision a separate, empty Preview MySQL database and configure its credentials only as private Render environment variables / private configuration. Do not commit `config/config.php`, credentials, production exports, or personal/member data.

The Render health endpoint intentionally checks only that the PHP web process responds. A healthy endpoint does not certify database connectivity or full application readiness.

## Initial setup

The Dockerfile installs the PHP extensions used by the application and enables Apache rewrite/header modules. Configure the Render Web Service to use this branch, Docker runtime, and `/health.php` health check.

## Safety

Do not attach a custom Production domain, do not import Production member/volunteer/finance data, and do not change the HostNin Production deployment workflow from this branch.
