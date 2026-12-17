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


## 9. Threat/mitigation closure matrix — Continuation 07

| Additional threat | Required mitigation and acceptance evidence |
|---|---|
| Stored/reflected XSS in feature text, comments, commit messages and provider data | Context-specific escaping on every render; untrusted provider payload; tests with HTML/script/event-handler payloads |
| CSRF on approve/reject, status changes, integration settings and evidence actions | Session-bound CSRF on every state-changing POST; reject GET mutation; test missing, invalid and cross-session tokens |
| IDOR across module, feature, task, approval and evidence IDs | Re-authorize parent and child scope on every read/write/download; cross-tenant/object-ID tampering tests |
| Malicious upload or unsafe evidence file | Allowlisted MIME/extension, size limit, generated storage name, private storage, content disposition/nosniff, malware scanning where available; never execute uploads |
| Session fixation/replay or stale privilege after role change | Strict cookie-only sessions, rotate ID on login, revalidate active account/role each request, expire/revoke on account disable |
| Approval collusion or self-approval | Immutable actor identity; compare requester/author/implementer/committer against approver; require independent reviewer |
| Dependency graph cycle/DoS | Reject self/cyclic edges, bounded traversal depth, indexed lookups and transaction-safe validation |
| Evidence poisoning or false provider success | Verify provider identity/signature where supported; bind evidence to immutable source ID, SHA, environment and timestamp; never trust user-supplied result labels |
| Data leakage through logs/errors | Generic user-facing error and opaque reference; redact secrets, tokens, cookies, SQL parameters and private payloads; restricted log access |
| Admin clickjacking/content-type confusion | Frame restrictions/CSP where compatible, nosniff, restrictive content types and safe download headers |
| Quota exhaustion / provider outage | Bounded polling, backoff for retryable errors, rate limits, circuit-breaker/stale state; no retry loop on 401/403 |
| Destructive or unauthorized release action | Tracker integrations remain read-only; no migration, merge, deployment, backup or restore trigger without separate explicit approval and protected operator path |

All rows are design requirements, not evidence of implemented controls. Acceptance requires route/action tests and security review against the actual PHP implementation. New permission identifiers remain unregistered until approved.


## 10. Continuation 08 — threat-model review outcome

The threat list is now mapped to acceptance groups: authorization/IDOR, XSS/CSRF/SQLi, evidence poisoning and revocation, approval collusion, dependency graph abuse, provider/API abuse, secret/log leakage, malicious uploads and release-action misuse. These controls remain **design requirements**, not implemented security features. Existing central auth, role registry, CSRF helpers, audit writer and private evidence route are source-verified controls on current routes; they do not automatically secure future Tracker routes.

Evidence revocation must be append-only, attributable, independently reviewed for Production/security evidence, and immediately remove the item from any active acceptance decision. Revoked evidence remains in restricted audit history. No evidence or approval may be physically erased through normal Tracker actions.
