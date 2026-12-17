# Remaining Audit Tasks — 2026-12-17

1. Complete RT-LOC-003: replace legacy Public picker paths with one shared Public/Admin picker contract.
2. Complete RT-LOC-004: add backward-compatible API pagination/continuation and tests beyond 1,000 rows.
3. Complete RT-LOC-005: centralize hierarchy rules and prevent Public/Admin contract drift.
4. Complete RT-LOC-006: hostile hierarchy, cross-branch tampering, cycle, RBAC/CSRF and browser regression coverage.
5. Acquire/reconcile authoritative nationwide locality sources; resolve duplicate and orphan records; generate a reviewed import preview.
6. Obtain read-only Production evidence for migrations 029, 030, 031 and 033; no schema changes until approved backup/restore proof exists.
7. Verify Production backup archive, encryption, checksum and isolated restore.
8. Run authenticated Production Admin tests with a dedicated authorized test account and non-sensitive test records.
9. Extend live production tests to locality API responses, additional public routes and all security headers.
10. Complete module-specific security retests: CSRF, XSS, SQLi, upload validation, authorization and session lifecycle.
11. Add/configure PageSpeed API access and capture real mobile scores; run accessibility and multi-device browser QA.
12. Payment: current flow is semi-automatic manual bKash/Nagad transaction-reference submission and Admin approval; a merchant API gateway, signed callback/webhook, replay protection and sandbox transaction suite are not evidenced.
13. Verify production PHP version, document root, file permissions, deployed file hashes and rollback readiness.
14. Finish full route/module inventory and publish a final scorecard only after retests.

**Production safety:** no destructive DB operation or real financial transaction was performed by this audit.
