# Development Tracker 2.0 — Acceptance Test Plan

**Status:** Planned test matrix; not evidence of completed acceptance.

## 1. Build and compatibility

- PHP 7.0 syntax scan across every changed PHP file.
- Run existing PHP lint, route, permission and module contract suites.
- Fresh isolated MySQL install and upgrade from supported schema baselines.
- Confirm InnoDB, utf8mb4 and collation for every proposed table.
- Verify no unsupported PHP syntax or unavailable MySQL feature.

## 2. Authorization matrix

For every route and action, test anonymous, read-only, Admin, reviewer/QA and Super Admin identities where applicable:
- View, list, search, filter, pagination.
- Create/update/archive/restore where authorized.
- Cross-record/object ID tampering.
- Direct URL access and forged POST.
- CSRF missing/invalid/expired.
- Session expiry, role change and account disable.
- Evidence download and attachment access.

Expected behavior: deny by default; no data leakage; no mutation on denied requests; security-sensitive denials are audited safely.

## 3. Lifecycle tests

- Validate every permitted transition and reject invalid jumps.
- Block Production Verified without required evidence and approval.
- Failed/Blocked require reason and next action.
- Reopen preserves prior status history.
- Deprecated items excluded from denominator but retained historically.
- Completion formula handles zero denominator and stale evidence.

## 4. Integration tests

- GitHub API success, pagination, missing permission, 401/403, 429, 5xx, timeout and stale cache.
- Duplicate webhook/event idempotency if webhooks are later approved.
- Workflow rerun creates new attempt without overwriting history.
- HostNin deployment evidence is bound to exact commit SHA.
- CI success alone never marks deployment or Production acceptance.
- SEO 403 is surfaced as failed/blocked, not silently retried or passed.
- PageSpeed report distinguishes API key missing, quota error and valid score artifact.

## 5. Data integrity and audit

- Unique stable keys, foreign keys and dependency-cycle rejection.
- Append-only status history and approval decisions.
- Central audit writer invoked for every state mutation.
- Existing audit hash-chain integrity test remains green.
- No raw secrets, cookies, private payloads or raw IPs in evidence.

## 6. Backup and database safety

- Existing backup metadata must not imply archive existence.
- Verify checksum and encrypted archive only in isolated environment.
- Restore test must be isolated and linked to a concrete backup evidence record.
- Production preflight is read-only and requires authorized Admin session.
- No migration runs during acceptance without explicit separate approval.

## 7. UX and accessibility

- Mobile widths, keyboard-only navigation, labels, focus order and contrast.
- Bengali UTF-8 rendering and long text wrapping.
- Empty, loading, stale, blocked, failed and permission-denied states.
- Server-side pagination and filter persistence/reset.
- No misleading green state for missing evidence.

## 8. Release gates

Required CI checks all green; code review approved; isolated migration tests pass; security findings triaged; deployment SHA matches approved commit; public smoke passes; authenticated Admin role/action matrix passes; read-only Production schema evidence captured; explicit Production acceptance recorded. A missing gate means “not verified”, not success.

 
## 8. Explicit browser-QA limitation

For PR #64 workflow run 50096614897, the job named “Production responsive browser QA (read-only)” completed successfully as a GitHub Job, but its steps show Playwright/Chromium installation **skipped** because the approved staging URL was not configured, and the actual mobile/tablet/desktop browser verification step was also **skipped**. The screenshot upload step completed, but this does not convert skipped browser execution into a pass. Report as: CI job success; responsive browser acceptance not run.


## 9. Continuation 07 — lifecycle, security and route acceptance additions

- For every state, test allowed and forbidden transitions, including Blocked resume to exact prior state, Failed remediation, Reopened after Production Verified, and Deprecated replacement trace.
- Reject self-dependency and multi-node Feature/Task dependency cycles; enforce bounded traversal under adversarial graph size.
- Attempt self-approval as requester, author, implementer and committer; every attempt must be rejected for Production/security-sensitive decisions.
- Change the approved commit, feature scope or evidence digest after approval; previous approval must become superseded and cannot authorize release.
- Expire/supersede smoke, authenticated acceptance, DB preflight, security review and backup restore evidence; each must display Stale/Unknown and block affected transitions.
- Test all five current roles against the verified existing routes and proposed Tracker actions; unregistered permissions must deny by default.
- Test all evidence endpoints for cross-record IDOR, unauthorized downloads, content-type sniffing and private-storage bypass.
- Test XSS payloads from all user/provider text fields, CSRF on every POST action, log redaction and generic error references.
- Test provider 401/403, 429, 5xx, timeout and quota exhaustion; 401/403 must not enter automatic retry loops.
- Browser QA is NOT RUN until an approved staging URL is configured and Playwright/Chromium plus mobile/tablet/desktop execution steps complete. A green wrapper job with skipped execution is not a pass.


## 10. Continuation 08 — approved manual CI validation route

The existing `.github/workflows/php-lint.yml` on `main` contains `workflow_dispatch` and has `permissions: contents: read`. It also restricts automatic `push` and `pull_request` triggers to `main`. The approved non-mutating validation route for stacked PR #65 is therefore:

1. Open GitHub repository → Actions → “PHP syntax check”.
2. Select “Run workflow”.
3. Select branch `docs/development-tracker-2-phase1-review-continuation06` (the exact current PR #65 head branch).
4. Run the workflow and verify the run's `head_sha` equals the latest PR #65 HEAD at dispatch time.
5. Record each job result. A run against an older head does not validate a newer commit.
6. Do not treat a skipped browser execution as passed; the workflow must explicitly execute browser tests against an approved staging URL before browser acceptance can pass.

The workflow dispatch route is documented but has **not been executed by this session**. The GitHub connector available here has no workflow-dispatch action. Until an operator runs it and the run is inspected, PR #65 CI remains NOT RUN / NOT VERIFIED.


## 11. Continuation 08 — evidence revocation and threat traceability

- Revoke evidence for wrong SHA, wrong environment, compromised source, invalid signature, inaccurate result and authorized withdrawal. Verify actor/reason/time are immutable and the original record remains visible as Revoked.
- Verify every approval and Production acceptance relying on revoked evidence is invalidated immediately; stale cached dashboard state must not retain a green/verified result.
- Verify a replacement evidence item is independently captured and linked; it must not rewrite the revoked item or inherit its approval.
- Verify unauthorized roles cannot revoke evidence, alter provenance, or bypass independent review.
- Verify revocation events use central audit logging and cannot be removed by normal Admin CRUD.
- Trace each security threat to at least one test group: RBAC/IDOR → Authorization matrix; XSS/CSRF/SQLi → Input/output and mutation tests; evidence poisoning/revocation → Evidence provenance tests; approval collusion → Lifecycle tests; provider abuse → Integration failure tests; secret leakage → log/output inspection; upload risk → evidence file tests; dependency DoS → graph-cycle/bounded traversal tests.
