# Development Tracker 2.0 — Product and Technical Specification

**Status:** Phase 1 architecture draft; documentation only  
**Project:** Madokmukto Foundation  
**Baseline:** main `bf7ab215058b40908d2b0bef0688f8ec47e81f41`  
**Audit evidence:** Phase 0 audit branch commit `bf2c06a41fac19a49a6fc70a7c927359dc8180cf`

## 1. Purpose

Evolve the existing Admin Development Progress Dashboard into an evidence-backed delivery management system without replacing the working route, layout, authentication or permission framework. The tracker must present trustworthy project status for the public website and Admin system, and must never equate planned, coded, merged, deployed and Production-verified work.

## 2. Product principles

1. Preserve `admin/development-progress.php`, its existing menu entry and `development.progress.view` permission.
2. Every displayed status must be backed by a repository, CI, deployment, test, review or operator evidence record.
3. No manually typed percentage may override the defined calculation.
4. Integrations are read-only by default. GitHub synchronization must not push code, merge PRs, trigger deployments or change repository settings.
5. Production DB access is not required for the dashboard to render; unavailable sources show stale/unknown/blocked states, never fabricated success.
6. Reuse existing issue, audit, backup and migration infrastructure where semantics match.
7. PHP 7.0, existing MySQL/PDO conventions and utf8mb4 are mandatory.

## 3. Actors and access

- **Super Admin:** configuration, integration credentials via private server configuration, approvals, security-sensitive actions and all tracker administration.
- **Admin:** maintain approved modules/features/tasks and evidence within granted permissions; view operational dashboards.
- **Reviewer/QA:** record review and test outcomes where explicitly authorized.
- **Read-only viewer:** view progress only if an explicit role/permission is granted; default remains deny.
- Existing central `admin_require_login()`, `admin_require_permission()`, CSRF and audit functions are authoritative. Do not invent a parallel authentication system.

## 4. Feature lifecycle

Allowed forward states: Planned → Ready → In Development → Code Complete → Code Review → Testing → QA Passed → Merged → Deployed → Production Verified.

Exceptional states: Failed, Blocked, Reopened, Deprecated.

Transitions must be validated server-side. A feature cannot jump to Production Verified without a successful deployment reference, required production smoke evidence, required authenticated acceptance evidence and an authorized verifier. Reopening a feature preserves history and requires a reason. Failed/Blocked states require a reason and next action.

## 5. Progress calculation

`Production Completion % = Production Verified approved features / Total approved in-scope features × 100`.

Rules:
- Exclude explicitly Deprecated items from numerator and denominator; retain their history.
- Planned, blocked, failed, pending, merged and deployed-but-unverified features are not complete.
- Display numerator, denominator, scope and “as of” timestamp beside the percentage.
- If the denominator is zero or source evidence is stale, show “Not yet measurable” rather than 0% or 100%.
- Separate code progress, QA progress, deployment progress and Production verification counts; do not blend them into the Production completion figure.

## 6. Functional scope

- Portfolio overview, modules, features, tasks, dependencies and roadmap.
- GitHub repository/branch/commit/PR/check synchronization (read-only).
- CI/CD and deployment evidence, including HostNin FTPS job state.
- QA runs, security findings, bugs/issues and acceptance evidence.
- Database preflight freshness and migration inventory evidence (read-only only).
- Backup inventory and restore-test evidence, without claiming metadata equals an actual archive.
- National Data Pipeline progress as a linked project workstream, without importing data.
- Notifications, reports, approvals, audit history and integration health.
- Search, filters, pagination, responsive layouts and accessible status indicators.

## 7. Non-functional requirements

- PHP 7.0 syntax and runtime compatibility; avoid typed properties, arrow functions, union types and newer syntax.
- MySQL/InnoDB and utf8mb4_unicode_ci for new text tables.
- PDO prepared statements; no dynamic SQL identifiers without strict allowlists.
- Server-side pagination and indexed filters.
- CSRF on every state-changing POST; POST/redirect/GET after successful writes.
- No secret values in HTML, logs, evidence, error messages or API responses.
- Timeouts, bounded retries, rate limits and source freshness for external APIs.
- Responsive Admin UX; keyboard operation and meaningful labels.
- Fail closed for permissions and unsupported lifecycle transitions.

## 8. Out of scope for Phase 1

No application code, migration, Production DB mutation, HostNin deployment change, credential setup, repository write API, automatic merge, automatic release or automatic Production approval is authorized by this specification.

## 9. Acceptance definition

The specification is accepted when the schema reuse matrix, page/permission matrix, lifecycle transition table, integration freshness policy, threat model and acceptance test plan are reviewed and approved. Production readiness is a separate later gate.

 
## 10. Lifecycle transition and evidence policy — review draft

### Feature and Task lifecycle

| State | Allowed next state | Required guard/evidence |
|---|---|---|
| Planned | Ready, Deprecated | Scope, owner and acceptance criteria complete before Ready |
| Ready | In Development, Blocked, Deprecated | Authorized owner starts work |
| In Development | Code Complete, Blocked, Failed | Implementation reference and test plan |
| Code Complete | Code Review, Reopened, Failed | Commit SHA and applicable local/CI checks |
| Code Review | Testing, Reopened, Blocked | Approved review; unresolved requested changes prevent advance |
| Testing | QA Passed, Reopened, Failed, Blocked | Required tests complete; failures cannot be ignored |
| QA Passed | Merged, Reopened | Required CI checks success and approved PR merge evidence |
| Merged | Deployed, Reopened | Exact merge commit SHA and deployment workflow reference |
| Deployed | Production Verified, Reopened, Failed | Exact deployed SHA, public smoke and required authenticated acceptance |
| Production Verified | Reopened, Deprecated | New relevant change, regression, expiry or authorized revocation reopens status |
| Blocked | Prior active state, Failed, Deprecated | Blocker reason, owner and next action; re-entry revalidates prior gates |
| Failed | Reopened, In Development, Deprecated | Failure reason and remediation record |
| Reopened | Ready, In Development, Blocked | Reassessment and reason; preserve full history |
| Deprecated | no ordinary forward transition | Explicit replacement/supersession decision; no silent deletion |

Transitions are server-side allowlisted, atomic with append-only history and central audit. State jumps are forbidden. Feature-level gates may be stricter than task-level gates. A Task cannot independently claim Production Verified unless it is explicitly designated a separately accepted deliverable.

### Approval lifecycle

Draft → Submitted → In Review → Approved or Rejected. A material scope/code/evidence change invalidates a prior approval and requires resubmission. Decisions are immutable; later decisions supersede rather than overwrite. Self-approval is prohibited for Production acceptance and security-sensitive changes. Rejection requires a reason.

### Production verification evidence

Minimum evidence bundle: exact feature scope and version; merged PR/commit SHA; successful deployment run bound to the same SHA and Production environment; current public smoke result; authenticated role/action acceptance where applicable; no unresolved blocking/critical finding; verifier identity, UTC time and approval reference. Deployment success alone never equals Production Verified. No evidence or stale evidence yields Unknown/Stale, not success.

### Evidence provenance and freshness

Every evidence item records source/provider, immutable source identifier/URL, observed_at UTC, captured_at UTC, commit SHA (when relevant), environment, test method, result, verifier/actor, safe summary and supersession link. Preserve original result; corrections create a new record.

Default freshness policy (configurable only by approved governance):
- Active PR/checks: 30 minutes while running; completed result remains current for 24 hours unless a new run/commit supersedes it.
- Deployment evidence: 24 hours for current environment state; historical deployment record remains immutable but cannot prove current health.
- Production public smoke: 6 hours for dashboard “current health”.
- Authenticated manual acceptance: 30 days, and immediately stale on relevant code, permission, schema or configuration change.
- DB preflight: 24 hours for observational display; never implies migrations were run.
- Security review: 30 days or until relevant code/dependency/config change.
- Backup restore evidence: 90 days or until backup format, key, storage or restore process changes.

Stale evidence is visible as Stale/Unknown. A failure remains a failure until a newer successful run for the same relevant SHA/environment supersedes it. Evidence URLs must be allowlisted; never fetch arbitrary user URLs (SSRF). Secrets, cookies, private logs and raw provider payloads are excluded.


## 11. Lifecycle edge-case guards — Continuation 07

- A Blocked item must retain `blocked_from_state`, blocker reason, owner and next action. Unblocking returns only to the recorded prior state and rechecks that state's entry requirements; it cannot bypass review, QA, merge or deployment gates.
- Failed → In Development requires a recorded remediation task/reason and preserves the failure evidence. Failed → Reopened requires a triage decision; neither path deletes or rewrites the failed run.
- Reopening from Merged, Deployed or Production Verified invalidates the current acceptance for the affected version. Historical deployment and verification evidence remains immutable and visible; a new version must pass the gates again.
- Deprecation requires a reason, authorized decision and (where applicable) replacement feature reference. Deprecated records are excluded from the current completion denominator but remain searchable/auditable. Re-activation is not a normal transition; create a replacement or explicitly approved superseding decision.
- Dependencies must reject self-links and cycles, including cycles spanning Feature and Task references. A blocked dependency must be visible in the critical path and cannot be treated as complete.
- Approval must bind to exact scope/version/commit and evidence digest. Any change to those values invalidates the approval and requires resubmission.
- The approver must not be the requester, author, implementer or sole committer of the same change for Production acceptance/security-sensitive decisions. If the project has insufficient independent approvers, the state remains Pending Approval; do not weaken separation of duties.
- A verifier must be authorized for the environment and evidence type. Expired or superseded evidence immediately blocks transition to Production Verified.


## 12. Evidence revocation contract — Continuation 08

Evidence is never silently deleted or edited to hide a previous result. Revocation is an append-only governance event containing evidence ID, revocation reason, actor, UTC timestamp, affected scope/version, decision reference and safe audit reference. Allowed reasons include incorrect source/provenance, compromised source identity, invalid signature, wrong commit/environment binding, materially inaccurate result, or authorized withdrawal.

A revoked item remains visible in history with status `Revoked`, cannot satisfy any current lifecycle gate, and immediately invalidates approvals/Production verification that relied on it. A replacement evidence item must be captured independently and linked as a successor; revocation does not automatically convert a failure to success. Revocation requires an authorized evidence-governance permission and independent review for Production/security evidence. No new permission is registered by this specification.
