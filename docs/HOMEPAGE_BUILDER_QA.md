# Homepage Builder QA & Release Boundary

## Source implementation
- Fixed registry: 16 existing Public Homepage sections/bands.
- Admin can create immutable visibility revisions; unknown section keys and malformed payloads are rejected.
- Separate creator, approver and publisher controls; creator cannot approve their own revision, and approver cannot publish the same revision.
- Publish pointer changes and publication history are written in one InnoDB transaction with required audit events.
- Rollback creates a new draft from a previously published revision; historical records are retained.
- Public templates continue to own markup, order, icons, media, CSS and JavaScript. Only visibility is data-driven.
- Missing migration, missing pointer, invalid data or database outage preserves the existing all-visible hard-coded homepage.
- Full-page preview now loads the real public PHP template, CSS, icon and image assets in an Admin-only session; it injects a selected revision for that request and never updates the publication pointer. বাংলা/English preview links are provided. Public forms/buttons are disabled in preview mode.

## Automated source checks
- PHP lint for every PHP file.
- Homepage Builder RBAC / CSRF / audit / workflow contract.
- Migration 026 idempotency and no-destructive-SQL contract.
- Public template section-registry integration checks.
- Existing route, RBAC, security, SEO, finance and navigation contracts remain in CI.

## Not yet verified
- Migration 026 has not been applied to any database.
- No authenticated Admin browser CRUD or maker-checker workflow has been executed. The new full-page iframe preview is source-implemented but still needs a real logged-in browser test.
- No MySQL transaction/concurrency/fault-injection or migration replay test has been run.
- No mobile/tablet/desktop visual regression has been run.
- No backup/restore rehearsal or rollback rehearsal has been run.
- No Production deployment or Production database operation is authorized by this work.

## Release gate
Apply Migration 026 only on an isolated staging database after confirming a restorable backup. Test with synthetic Admin users and records, verify all three role boundaries, preview, publish, history, fallback and rollback draft. Production deployment remains blocked until these checks and the wider Issue #7 acceptance gates pass.
