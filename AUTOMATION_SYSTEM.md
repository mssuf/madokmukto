# Madokmukto Foundation — Central Automation System

## Purpose
This repository is the source of truth for development governance, department workflows, task dependencies, approval gates and delivery evidence. This implementation is additive: it does not replace the existing PHP website, HostNin deployment, database safeguards or current GitHub Actions workflows.

## System map
Owner / authorized committee → scope and approvals → GitHub Issues and Projects → feature branch → pull request → CI → review and approval → merge to main → existing HostNin deployment → production health verification → release evidence and monitoring.

Render remains a separate integration lane until the intended service, runtime, database and environment variables are verified.

## Platform responsibilities
- ChatGPT: planning, drafting, analysis and operator assistance. It does not hold repository secrets or silently approve releases.
- GitHub: source control, issues, pull requests, CI, approval evidence and workflow history.
- HostNin: current production website deployment through the existing hostnin-auto-pull.yml workflow.
- Render: optional/parallel service platform only after service details are explicitly verified. This change does not create or modify a Render service.

## Standard task record
Every work item must identify: unique ID, department, title, owner role, priority, status, acceptance criteria, dependencies, target milestone, approval gate, evidence links and rollback/mitigation note where applicable.

Allowed statuses: backlog, ready, in_progress, blocked, in_review, approved, done, cancelled.

## Department workflow register
The machine-readable source is automation/workflows.json. It defines eight department streams:
1. Governance and Secretariat
2. Programmes and Community Development
3. Youth, Education and Sports
4. Community Outreach and Awareness
5. Membership and Volunteers
6. Finance and Audit
7. Digital, Website and IT
8. Monitoring, Evaluation and Reporting

Each stream has role ownership, dependencies, repeatable tasks and a gate. Department leads must convert approved tasks into GitHub issues before execution. This register is a workflow template, not evidence that named people have been appointed or programme content approved.

## Approval gates
- G1 — Scope: new module, policy or material scope change.
- G2 — Technical: code/configuration review, passing checks and PR approval.
- G3 — Data safety: database migration/import/restore requires verified backup and restore evidence plus explicit operator approval.
- G4 — Release: production release requires approved PR and passing required checks.
- G5 — Verification: production health evidence and rollback note after each release.

No workflow grants itself authority to approve G1, G3 or G4.

## Automation flows
### Development
Issue accepted → owner and acceptance criteria → feature branch → implementation → CI → PR review → approval → merge.

### Production release
Merge to main → existing HostNin deployment workflow → existing production health workflow → operator reviews evidence. Feature branches and PRs must not deploy production.

### Database operations
Read-only preflight → verified backup/restore → isolated migration test → explicit G3 approval → authorized controlled execution → integrity verification. This system does not automatically mutate production data.

### Incident handling
Failed check/deployment/health probe → incident record → owner/severity → safe evidence collection → fix PR → re-verification.

## Existing automation preserved
- .github/workflows/php-lint.yml — PHP 7.0 syntax and repository contract checks.
- .github/workflows/hostnin-auto-pull.yml — current HostNin production deployment and its safety exclusions.
- .github/workflows/production-health.yml — scheduled and post-deployment production checks.
- Database and locality workflows remain independent and retain their current safety boundaries.

## CI validation added
.github/workflows/automation-governance.yml validates the workflow register on relevant pull requests, pushes to main and manual dispatch. It checks schema shape, unique IDs, dependency references, valid gate references and safety rules. It does not deploy.

## Database migration numbering
The central workflow task tables use Migration 039. Versions 035–038 are reserved by the Personal Accounts feature branch; keep this numbering boundary to avoid migration-version collisions when feature branches are reviewed and integrated.

## Rollout plan
1. Phase 1 — Governance baseline: add and validate this workflow register and CI.
2. Phase 2 — GitHub operations: map approved tasks to Issues/Projects and add labels/milestones after owner confirmation.
3. Phase 3 — Render integration: verify the intended Render service and deployment model; add only required service-specific configuration and secrets.
4. Phase 4 — Operational dashboards: connect task status, deployment outcomes and health evidence.
5. Phase 5 — Acceptance: department lead review, owner sign-off and documented handover.

## Acceptance checklist
- [ ] Workflow manifest validates.
- [ ] Governance CI passes on the feature branch / PR.
- [ ] Existing production deployment workflow is unchanged.
- [ ] No production database operation is performed.
- [ ] Render integration is separately verified before activation.
- [ ] Owner approves department ownership, task priorities and release policy.
