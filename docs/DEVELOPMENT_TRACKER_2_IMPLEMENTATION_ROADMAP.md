# Development Tracker 2.0 — Implementation Roadmap

**Status:** Proposed phased plan; all phases require evidence-based gates.

## Phase 0 — Existing System Inspection
Repository-source inspection is sufficiently developed to proceed with architecture. Production DB migration inventory remains blocked pending approved authenticated read-only evidence. Live SEO 403 remains open.

## Phase 1 — Technical Specification and Architecture
- Review eight Phase 1 documents.
- Confirm existing table reuse and permission mapping.
- Produce ERD and route/action matrix.
- Resolve outstanding version/runtime assumptions.
- Obtain architecture approval before DDL or code implementation.

**Exit:** signed-off scope, schema reuse map, security model, acceptance matrix and implementation backlog.

## Phase 2 — Core Tracker Database and Backend
- Implement only approved minimal tables through existing migration runner.
- Add repository/service layer with PDO prepared statements.
- Add validated lifecycle transition service and evidence provenance.
- Add append-only status/approval history and central audit integration.
- Isolated MySQL fresh-install/upgrade tests.

## Phase 3 — Admin Page Structure and UI
- Preserve current dashboard route and visual design.
- Add modules/features/tasks and roadmap views.
- Add evidence drill-down, filters, pagination and stale/blocked states.
- Enforce route and object-level permissions.

## Phase 4 — GitHub and CI/CD Integration
- Read-only GitHub synchronization.
- Commit/PR/check/workflow evidence mapping.
- HostNin deployment evidence bound to exact SHA.
- API quota, pagination, retry and freshness behavior.

## Phase 5 — QA and Security Automation
- Role/action matrix, CSRF, IDOR, XSS, SQLi and audit tests.
- Lifecycle transition and progress formula tests.
- Integration fault injection and stale evidence tests.
- Accessibility/responsive QA.

## Phase 6 — Deployment and Production Monitoring
- Approved code review and all required CI checks.
- Deploy through existing HostNin workflow.
- Public smoke and authenticated Admin acceptance separately.
- Read-only Production DB preflight; no automatic migrations.

## Phase 7 — Reports, Notifications and Project Intelligence
- Evidence-backed progress reports and trend snapshots.
- Notification preferences and delivery health.
- Dependency/blocked-task summaries and scheduled read-only sync.

## Phase 8 — Full Acceptance and Production Verification
- Confirm exact deployed SHA.
- Verify all approved role/action cases.
- Confirm no unresolved critical security findings.
- Record explicit Production verifier and evidence.
- Mark only eligible features Production Verified.

## Change control

Each phase uses a feature branch and PR. No merge with failing/pending required checks. No Production DB write, migration, locality import, backup restore or permission expansion without separate explicit approval.
