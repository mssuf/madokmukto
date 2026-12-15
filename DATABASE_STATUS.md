# Database Status

**Baseline:** `main` at `300cdd02720610f2c7b99a5791590b51662a6dd9` (2026-12-15)

## Production evidence

- Last operator-supplied authenticated Preflight before PR #34 deployment: **5/6 checks ready**.
- Failure stage: `Migration 029 locality schema`.
- Reference: `c256f8f012a2`.
- Operator confirmed: **No database changes were made.**
- PR #34 subsequently deployed additional granular read-only diagnostic stages. A fresh authenticated Preflight is required; the earlier reference predates this deployment.
- The report previously observed database connectivity, initial application schema, canonical locality table and migration tracking readiness. Do not infer any additional state beyond the report.

## Migration status

- Migrations 029–033 are **not confirmed applied in Production**.
- Migration 029 locality schema requirements include provenance columns, expanded locality types and source-record unique index.
- Migration 030 staging tables, Migration 031 geocode schema and Migration 032/033 visitor schema must each be checked independently.
- Existence of a table or a migration record alone is not sufficient proof of full migration correctness.

## Safety controls

- Database Preflight is read-only.
- No Production DDL, DML, migration, import, backup or restore operation was performed in the latest release.
- High-risk locality migration gate remains disabled by default.
- No actual encrypted backup archive, checksum manifest and isolated restore evidence has been verified.
- Do not run migrations 029–033, import locality data, or alter Production schema/data without separately verified backup/restore evidence and explicit approval.

## Next action

Run authenticated `/admin/database-preflight.php` on the post-PR #34 Production deployment. Record only the ready count, exact failing stage and reference ID; do not share credentials, database names or raw exception details.
