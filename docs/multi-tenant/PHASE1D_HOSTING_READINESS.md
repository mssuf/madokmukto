# Phase 1D — Hosting Readiness and Development Bootstrap Preflight

## Scope and safety

This phase is based on the Phase 1C branch and is intentionally non-mutating. No production deployment, database connection, migration, DNS/SSL/FTP/Document Root change, database creation, tenant marker insertion, tenant activation or PR merge is performed.

## Implemented source deliverables

- `scripts/development-deployment-target-guard.py`: exact-host and exact-path guard for the intended onik target; canonicalizes paths to detect equality and parent/child overlap; performs no writes.
- `tests/development-deployment-target-guard-test.py`: exact target, wrong domain, Primary path, parent/child overlap, unknown target and symlink-to-Primary tests.
- `scripts/production-schema-inventory-readonly.sql`: SELECT-only metadata inventory for version, tables, columns, keys, foreign keys and actor references.
- `scripts/development-tenant-bootstrap-preview.py`: JSON preview for onik identity and all unverified gates; performs no resource creation.
- Matching contract tests and a dedicated Phase 1D GitHub Actions workflow.
- Evidence reports for hosting, database, backup/restore and bootstrap readiness.

## Current evidence

- GitHub main commit remained `bf7ab215058b40908d2b0bef0688f8ec47e81f41` in the latest commit search.
- PRs #68, #69 and #70 were found open and Draft; no merge was performed.
- Phase 1C latest fetched PR workflow run: `50127569690`, completed successfully with all three jobs successful (PHP 7.0/package/isolation, MySQL 8.0, MySQL 5.7).
- Phase 1A and 1B previously known PR runs `50118938478` and `50120530177` were successful. Their latest run state must be refreshed when reviewing this branch.
- User-supplied Document Roots are recorded as USER-SUPPLIED, not hosting verified.
- Public endpoint inspection was unavailable in this session; DNS and SSL are NOT VERIFIED, not marked failed.
- HostNin FTP mapping, actual Document Roots, MySQL version/capacity and Development database availability are BLOCKED pending account evidence.
- No actual backup archive/checksum/isolated restore evidence was supplied; backup/restore is BLOCKED.

## Deployment target note

The guard validates a configured intended path, not the actual HostNin mapping or FTP write permissions. The expected onik path must be independently confirmed in HostNin before any deployment is considered. This CI contract does not authorize a deployment.

## Completion boundary

Source deliverables and their CI tests may be marked CI-VERIFIED only after the Phase 1D workflow passes. Hosting, database capacity and backup/restore remain blocked until independent evidence is supplied. Phase 1E requires a separate explicit approval.
