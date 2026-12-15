# Master Changelog

## 2026-12-15 — Production Preflight follow-up (in progress)

- Received a fresh authenticated Preflight failure at `initial application schema`, reference `12bf7a74a8ea`; the operator reported no database changes.
- Repository inspection found eleven sequential prepared table-existence lookups in the initial schema check. The planned fix consolidates this into one read-only `information_schema.tables` inventory query and isolates query, fetch, normalization, missing-table evaluation and result append stages.
- This is a diagnostic/resilience change, not a confirmed root-cause fix until Production Preflight is re-run.


## 2026-12-15 — Verified baseline

- Merged PR #22, splitting Production Database Preflight's connection-check rendering into evaluation, detail preparation and record append diagnostic stages.
- PHP syntax check passed for main commit `f61867e77d1c8664391717c665f6fd63deb98794`.
- HostNin automatic FTP deployment succeeded for that commit.
- Production availability/security smoke test succeeded: homepage HTTP 200, Admin login HTTP 200, unauthenticated Analytics HTTP 302, public routes HTTP 200, selected security headers/assets, sitemap and robots checks passed.
- Scheduled SEO health audit workflow completed successfully. Its Google PageSpeed mobile subtask completed in `needs_api_key` mode; no PageSpeed scores were generated.
- No Production database migration or data mutation was performed as part of this release.

## Previously verified capabilities (historical baseline)

- Local Bangladesh DB-IP Lite GeoIP pipeline and approximate visitor location reporting code.
- GeoIP private artifact HTTP access checks.
- Migration 032 visitor source schema and Migration 033 approximate location schema code.
- High-risk locality migration gate for migrations 029/030/031.
- Production preflight read-only diagnostics and migration tracking checks.

Historical code presence does not prove the corresponding Production database migrations have been applied.
