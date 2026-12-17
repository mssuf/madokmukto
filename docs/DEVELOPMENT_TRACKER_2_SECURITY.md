# Development Tracker 2.0 — Security Architecture

**Status:** Threat-model draft; no security configuration changed.

## 1. Trust boundaries

- Browser ↔ Admin PHP application.
- Admin application ↔ MySQL database.
- Tracker ↔ GitHub API.
- GitHub Actions ↔ HostNin FTPS deployment.
- Public production endpoints ↔ automated smoke/SEO runners.
- Private evidence/files ↔ authenticated Admin download boundary.

## 2. Primary threats and controls

| Threat | Required controls |
|---|---|
| Unauthorized feature/task mutation | Central RBAC, default deny, object-level authorization, CSRF |
| IDOR on evidence/download | Recheck parent-record permission on every request; opaque storage key; deny direct public access |
| SQL injection | PDO prepared statements; allowlisted sort/filter identifiers |
| XSS in titles/comments/provider data | Context-aware output escaping; treat external API content as untrusted |
| CSRF/replay | Session-bound CSRF tokens; POST-only mutations; idempotency for provider events |
| Secret leakage | Private config/Actions secrets only; output masking; no token persistence |
| SSRF through evidence URLs | Do not fetch arbitrary user URLs server-side; allowlist provider hosts |
| Webhook spoof/replay | Signature verification, timestamp window, event ID deduplication; only if enabled |
| API abuse/quota exhaustion | Read-only least scope, bounded polling, rate-limit handling |
| False completion/deployment | Evidence-bound state transitions and separate approval |
| Audit tampering | Existing central audit writer/hash chain; append-only history |
| Backup exposure | Private storage, encrypted archives, isolated restore, strict retention |
| Stale source data | Freshness timestamps and explicit stale/unknown UI |

## 3. Authorization

Use existing `admin_require_login()` and `admin_require_permission()`. New permission identifiers must be registered and mapped to roles after review. Never trust hidden UI controls as authorization. Validate both action permission and record ownership/scope.

## 4. Input/output and storage

Validate lengths, enums, identifiers and dates server-side. Escape output at render time. Store uploads outside public web root or use existing private evidence storage controls. No raw provider payload or secrets in logs. Evidence links must be HTTPS and host-allowlisted.

## 5. Audit requirements

Audit actor, action, entity, entity ID, outcome, timestamp and safe reference. Do not log passwords, tokens, cookies, session IDs, raw request bodies or private database identifiers. Audit failures on sensitive writes must fail closed if that matches existing central policy.

## 6. Operational controls

- Least-privilege GitHub read scope.
- Private HostNin configuration excluded from deployment.
- TLS for external connections.
- No automatic production migration, merge or deployment from Tracker UI.
- Security review for every new integration and permission.
- Rate-limited read-only production health checks.
- Dependency and PHP runtime compatibility review.

## 7. Security acceptance

All route/action authorization tests, CSRF tests, IDOR/download tests, XSS/SQLi tests, secret scanning, audit-chain integrity, API failure handling and PHP 7.0 compatibility checks must pass before release.

 
## 8. Evidence policy and freshness governance

Use the provenance/freshness contract in the Database Architecture document. Additional security requirements:
- Source URLs must be HTTPS and host-allowlisted; no arbitrary server-side URL fetches.
- Provider text, branch names, commit messages and issue content are untrusted input and must be contextually escaped.
- Store only safe excerpts/identifiers; do not persist credentials, authorization headers, cookies, private logs or full provider response bodies.
- Stale evidence must not authorize a lifecycle transition.
- Production acceptance requires independent authorized verifier evidence; prohibit self-approval for the same change.
- All evidence reads/downloads require parent-record authorization and audit logging.
