# Admin System Status

**Baseline:** `main` at `300cdd02720610f2c7b99a5791590b51662a6dd9` (2026-12-15)

## Status policy

A module is **ACTIVE** only after authenticated Production workflow verification for the relevant role. Source checks and isolated CI prove code/test coverage, not Production acceptance.

## Evidence-based module matrix

| Admin module | Current status | Evidence / remaining acceptance |
|---|---|---|
| Login, session, dashboard and account | TESTING | Authenticated HTTP runtime CI; Production smoke verifies login route and unauthenticated redirect only. |
| Central RBAC and permissions | TESTING | Central permission contract suite; role-by-role Production denial/allowance tests remain. |
| Website settings | BUILT | Authenticated HTTP/MySQL runtime CI; verify live settings propagation. |
| Homepage Builder | BUILT | Revision, preview, publish and rollback contracts plus isolated HTTP/MySQL tests; Production content workflow not fully accepted. |
| Pages and navigation/menu | BUILT | Authenticated HTTP/MySQL runtime tests; verify public rendering and permission boundaries. |
| News, activities and notices | BUILT | Authenticated runtime CI and public routes; verify publication, scheduling, media and archive journeys. |
| Members and volunteers | BUILT | Authenticated HTTP/MySQL runtime CI; verify approval, status changes and restricted personal data. |
| Campaigns, funds, donation and finance | BUILT | Isolated finance/HTTP/MySQL tests; live gateway and real financial operations are not claimed active. |
| Contact messages and notifications | BUILT | Authenticated runtime CI; verify assignment, status, notification delivery and audit trail. |
| Media Gallery / Library | BUILT | Upload validation, usage tracking, reversible trash/restore tests; Production storage acceptance remains. |
| Community Data / locality import preview | BUILT | Community Data HTTP/MySQL and preview contracts; canonical Production import is not approved. |
| Visitor Analytics | BUILT | Authenticated runtime CI; verify privacy controls and retention in Production. |
| SEO settings | BUILT | RBAC, CSRF, allowlist, audit and responsive contracts; live SEO audit follow-up PR #33 is pending. |
| Database Preflight / Update | TESTING | Read-only diagnostics deployed; migration execution remains separately gated and unauthorized. |
| Backup Operations | TESTING | Policy and isolated MySQL integration tests; actual encrypted Production archive/checksum/restore evidence absent. |
| Audit logs / integrity | BUILT | Authenticated runtime and integrity contracts; production log review is not available through current workflow. |

## Required acceptance

- Test positive and negative permission cases for every role and action.
- Verify CSRF, session lifecycle, object-level authorization, output escaping and upload MIME/size limits.
- Verify Admin changes flow to the public site and preserve audit history.
- Verify backups by creating and restoring an actual encrypted archive in an isolated environment.
- Never mark a module ACTIVE from a skipped browser test or source-only contract.
