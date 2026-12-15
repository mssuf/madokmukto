# Automation Status

**Baseline:** `main` at `300cdd02720610f2c7b99a5791590b51662a6dd9` (2026-12-15)

## Current automation evidence

| Automation | Status | Latest evidence / limitation |
|---|---|---|
| PHP 7.0 syntax + integration CI | ACTIVE | Main run `49547377734`: 26/26 jobs passed. |
| Database Preflight Safety | ACTIVE | PR #34 safety workflow passed; Production Preflight remains a manual authenticated operator step. |
| HostNin automatic FTP deployment | ACTIVE | Main commit `300cdd0`, run `49547377699`: success. |
| Production availability/security smoke | ACTIVE | Run `49547536557`: success. |
| Responsive browser QA | ACTIVE for configured suite | Main CI browser QA job passed; coverage is limited to configured journeys. |
| Scheduled SEO audit | TESTING | PageSpeed job passed; live endpoint/sitemap audit was still running at last check. |
| SEO audit retry hardening | IN DEVELOPMENT | PR #33 adds safe transport diagnostics and bounded rate-limit-aware backoff; latest CI and review pending. |
| GeoIP local database update | BUILT / MONITOR | Local-only pipeline exists; validate freshness and workflow outcomes separately. |
| Backup scheduling and restore | BLOCKED | No verified encrypted archive/checksum/restore evidence; do not claim operational backup readiness. |
| Automated Production migrations/imports | DISABLED | High-risk migration gate must remain disabled pending approval and backup proof. |

## Guardrails

- CI and deployment are separate: require both successful code checks and HostNin deployment evidence.
- A deployment success must be followed by Production smoke verification.
- Do not print secrets, raw response bodies, private database identifiers or raw exception messages in logs.
- Retries must be bounded and respect HTTP 429 rate limits.
- No automation may execute unapproved Production DDL/DML, imports, migrations or destructive recovery.
