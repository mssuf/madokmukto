# Development Tracker 2.0 — Automation and Integration Design

**Status:** Read-only-by-default design; no tokens or integration settings changed.

## 1. GitHub integration

Use GitHub API read operations to synchronize repository identity, default branch, commit SHA, PR state, review state, check runs, workflow runs/jobs and release tags. Store external IDs, observed timestamp and safe status summary. Do not request repository write permissions. Never auto-merge, push commits, edit branch protection or trigger workflows.

## 2. CI/CD and HostNin

- Treat PHP CI as code/test evidence.
- Treat HostNin FTPS workflow success as file deployment evidence for the exact SHA.
- Treat production smoke as public availability/security evidence.
- Treat authenticated Admin acceptance as a separate test class.
- The FTPS workflow does not apply database migrations; migration state is independently verified.
- Do not infer deployment from a green CI check or infer acceptance from a successful file upload.

## 3. Polling and freshness

- Poll only active PRs/workflows frequently; use bounded intervals and GitHub rate-limit headers.
- Use webhook delivery if later approved and safely configured; verify signatures and replay protection.
- Persist last successful cursor/checkpoint and last observed timestamp.
- On API quota, timeout or permission error, preserve last-known result but mark it stale.
- Use bounded exponential retry for transport/5xx; honor Retry-After for 429. Do not retry 401/403 as transient.
- Avoid duplicate events with provider+external ID idempotency keys.

## 4. Automation lifecycle

Planned → Ready → Running → Success / Failed / Blocked / Skipped. Every run records trigger, source SHA, start/end, environment, output summary and evidence reference. Retry creates a new attempt linked to the previous attempt; never erase failure history.

## 5. Safe automation catalogue

- GitHub metadata/check synchronization: read-only.
- PHP syntax and contract tests: CI only.
- Security dependency/static checks: CI only, reviewed findings.
- Production public smoke: GET-only and rate-limited.
- SEO endpoints: GET-only, serial requests, bounded retry and explicit 403 reporting.
- Production database preflight: authenticated Admin read-only flow only.
- Backup validation: isolated environment only; do not initiate Production backup/delete/restore automatically.
- Locality dataset: validation/preview only; Production import requires separate explicit approval.
- Notifications/reports: safe summaries only.

## 6. Failure policy

403 means access denied or policy mismatch, not retryable transient failure by default. 429 follows Retry-After/backoff. 5xx/transport may retry within a bounded budget. Any exhausted failure is visible and creates/links an issue only through an authorized workflow.

## 7. Secret management

Provider credentials, if later approved, belong only in private HostNin configuration or GitHub Actions secrets with minimum scopes. Never store token values in tracker tables, commits, logs, HTML or reports. Mask secret-shaped output. Rotate/revoke through the provider's authorized settings, not through tracker UI.

## 8. Observability

Track source, last sync, last success, error class, retry count, rate-limit reset and staleness. Do not retain raw HTTP bodies, cookies, authorization headers or sensitive request URLs.
