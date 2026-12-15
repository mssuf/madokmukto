# Master Changelog

## 2026-12-15 — PR #24 deployed and verified

- Merged PR #24 to `main`: `4df3c591daabacaf2febaa0d136c3f0cf84ee950`.
- Replaced eleven sequential base-table metadata lookups with one read-only `information_schema.tables` inventory query.
- Added isolated failure stages for metadata query, fetch, normalization, missing-table evaluation and result append.
- Extended `tests/database-preflight-contract.sh` for the read-only inventory query and diagnostic stages.
- Updated operational documentation to record the deployment and verification evidence.
- HostNin FTP deployment [49525439410](https://github.com/mssuf/madokmukto/actions/runs/49525439410): success.
- PHP syntax/integration workflow [49525439365](https://github.com/mssuf/madokmukto/actions/runs/49525439365): all 26 jobs succeeded.
- Production availability/security smoke test [49525612963](https://github.com/mssuf/madokmukto/actions/runs/49525612963): success.
- No Production database migration, import, backup or data mutation was performed.
- The original Production Preflight failure is not yet confirmed resolved; a fresh authenticated retest is pending.

## 2026-12-15 — Production Preflight incident

- Received a fresh authenticated Preflight failure at `initial application schema`, reference `12bf7a74a8ea`; the operator reported no database changes.
- Repository inspection found eleven sequential prepared table-existence lookups in the initial schema check.
- PR #24 consolidated these into one read-only metadata inventory query and separated diagnostic processing stages.
- This was a diagnostic/resilience change, not a confirmed root-cause fix until Production Preflight is re-run.

## 2026-12-15 — Earlier verified baseline

- Merged PR #22, splitting Production Database Preflight's connection-check rendering into evaluation, detail preparation and record append diagnostic stages.
- PHP syntax check, HostNin deployment and Production availability/security smoke test succeeded for the earlier baseline.
- Scheduled SEO workflow has previously completed in `needs_api_key` mode for PageSpeed; no PageSpeed scores were generated.
- No Production database migration or data mutation was performed as part of those releases.

## Previously verified capabilities (historical baseline)

- Local Bangladesh DB-IP Lite GeoIP pipeline and approximate visitor location reporting code.
- GeoIP private artifact HTTP access checks.
- Migration 032 visitor source schema and Migration 033 approximate location schema code.
- High-risk locality migration gate for migrations 029/030/031.
- Production preflight read-only diagnostics and migration tracking checks.

Historical code presence does not prove the corresponding Production database migrations have been applied.
