# Next Tasks

Updated: 2026-12-15  
Baseline: `4df3c591daabacaf2febaa0d136c3f0cf84ee950`

## P0 — Confirm Production Preflight after PR #24
- [x] Merge the read-only schema diagnostic refinement.
- [x] Deploy commit `4df3c59` through HostNin automatic FTP.
- [x] Confirm PHP syntax/integration workflow: 26/26 jobs succeeded.
- [x] Confirm Production availability/security smoke test succeeded.
- [ ] Ask operator to rerun authenticated `/admin/database-preflight.php` and capture ready count, exact failure stage and reference ID only.
- [ ] If Preflight fails, correlate the new reference with approved private hosting error logs if available; never request credentials or database names.

## P0 — Backup and migration safety
- [ ] Specify actual backup archive format, encryption-at-rest, checksum manifest and retention policy.
- [ ] Implement/verify backup creation and isolated restore in a non-production test environment.
- [ ] Keep Migration 029/030/031 gate disabled until evidence and explicit approval are recorded.
- [ ] Do not run migrations 029–033 against Production without separate approval.

## P1 — Admin assurance
- [ ] Continue authenticated CRUD and granular RBAC integration tests using disposable CI database/users.
- [ ] Verify CSRF/session and upload protections for each Admin module.
- [ ] Add audit-log and finance integrity regression cases.
- [ ] Treat CI coverage as separate from Production authenticated acceptance.

## P1 — Bangladesh locality registry
- [ ] Build a documented source/coverage/license matrix.
- [ ] Validate candidate datasets and hierarchical parent links.
- [ ] Stage only; no canonical Production import until review and approval.

## P2 — Public website and dashboard
- [ ] Perform mobile-first UX/accessibility review of homepage and key public journeys.
- [ ] Produce a small preview milestone before substantial visual changes.
- [ ] Improve bilingual content and Admin content-management workflows.

## P2 — Automation
- [ ] Make PageSpeed audit status explicit when API key is missing and document secret setup without exposing it.
- [ ] Keep scheduled health, SEO and GeoIP updater workflows monitored.
- [ ] Add authenticated acceptance workflow in a disposable environment.

## Guardrails
- No secrets in Git.
- No direct Production DB mutation, migration, import or destructive operation without explicit approval.
- Do not describe a route smoke test as proof of complete application readiness.
