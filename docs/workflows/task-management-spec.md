# বিভাগভিত্তিক Workflow Task Management — Specification

**Project:** মাদকমুক্ত ফাউন্ডেশন  
**Status:** Proposed specification  
**Target:** Render Preview / Workshop only  
**Source branch:** `render-preview`

## 1. Departments

1. Administration, governance and policies
2. Programs and social activities
3. Membership, youth and volunteers
4. Finance, budget and financial controls
5. Communications, publications and partnerships
6. Digital platform, data and website
7. Monitoring, evaluation and reporting
8. Risk, safeguarding and privacy

## 2. Task record

Each task must contain:

| Field | Requirement |
|---|---|
| Task ID | Immutable unique identifier |
| Department | One of the eight departments |
| Title / description | Clear deliverable-oriented wording |
| Owner / backup owner | Role or approved admin account; may remain unassigned |
| Dependencies | Zero or more prerequisite task IDs |
| Priority | Low / Normal / High / Critical |
| Due date | Optional until approved |
| Status | Controlled state listed below |
| Deliverable / evidence | Link or concise non-sensitive reference |
| Approval gate | None / Department review / Management approval / Board approval |
| Reviewer | Authorized reviewer role/account |
| Created/updated by and timestamps | Audit metadata |

Do not store passwords, secrets, health details, or unnecessary personal data in task descriptions, GitHub issues, or evidence fields.

## 3. Status lifecycle

- `not_started`: created, work not begun
- `in_progress`: work underway
- `blocked`: dependency or decision prevents progress; blocker reason required
- `in_review`: submitted with deliverable for review
- `approved`: reviewer accepted the deliverable
- `completed`: all required approvals and completion conditions satisfied
- `cancelled`: cancelled with reason and authorized actor

A task cannot move to `in_progress` while a required dependency is incomplete. A task cannot move to `approved` without an authorized reviewer. A task cannot move to `completed` while a required approval gate is pending. Reopening a completed task must preserve the prior audit history.

## 4. Approval gates

- Department review: designated department reviewer.
- Management approval: authorized management role.
- Board approval: recorded as a formal decision by the institution's authorized body.
- Financial, policy, contract, public communication, and Production-release approvals remain separate from ordinary task status.
- The application must not infer institutional approval from a GitHub merge, a Render deployment, or an Admin user having general access.

## 5. Dashboard

Provide:
- Overall totals and status counts.
- Department filter and department summary.
- My tasks / unassigned tasks.
- Blocked tasks and unresolved dependencies.
- Overdue tasks (due date before current date and status not completed/cancelled).
- Pending review and approval gates.
- Task detail with dependency chain, deliverable reference, and audit history.

Dashboard counts must respect the signed-in user's permissions. Do not expose finance or sensitive case-related task details to roles without explicit permission.

## 6. Permissions and audit

Proposed permission keys (to be mapped to existing Admin role policy before coding):
- `workflow.view`
- `workflow.task.create`
- `workflow.task.update`
- `workflow.task.assign`
- `workflow.task.review`
- `workflow.task.approve`
- `workflow.manage`

All writes require authentication, CSRF validation, server-side permission checks, input validation, and prepared SQL statements. Record create/update/status/assignment/review/approval actions in the existing audit mechanism. Deny by default.

## 7. Implementation dependencies

1. Confirm the organization's actual department owners and approval authority.
2. Review current Admin route structure and role-permission helpers.
3. Review migration conventions and database preflight.
4. Finalize task schema and transition rules.
5. Implement on a feature branch and run static/security checks.
6. Deploy to Render Preview and perform role-based QA.
7. Obtain explicit Production release approval before changing Main Hosting.

## 8. Database migration safety

No migration is authorized by this specification. Before any schema change:
- Verify exact target database identity.
- Run the existing read-only database preflight.
- Verify a real backup archive, checksum, and isolated restore.
- Obtain explicit authorization for the migration.
- Never run Preview migrations against Production or vice versa.

## 9. Acceptance criteria

- All eight departments can be represented.
- Task fields and status lifecycle match this specification.
- Dependency blockers are enforced server-side.
- Approval gates and role checks are enforced server-side.
- Audit trail captures all material changes.
- Dashboard summaries and filters match database records.
- Render Preview QA passes for each role.
- Production remains unchanged until separately approved.

## 10. Open decisions

- Confirm real department names and owners.
- Confirm approval authority and reviewer matrix.
- Confirm default priority and due-date policy.
- Confirm whether task evidence is stored as metadata/link or uploaded file.
- Confirm which Admin roles receive each proposed permission.

## 11. Verified Admin integration constraints

The current code on the feature branch was inspected before implementation:

- The existing Admin roles are `super_admin`, `admin`, `editor`, `accounts`, and `reviewer`.
- `admin_role_can(string $role, string $permission)` in `includes/admin_auth.php` is the central role-permission policy and denies unknown permission keys by default.
- `admin_require_permission($user, $permission)` enforces authorization at the server route. Navigation visibility in `includes/admin_layout.php` is not a substitute for this route-level check.
- The current navigation is grouped by institutional, content, finance, and control areas. A Workflow entry must be added only with an explicit permission policy.
- No `workflow.*` permission key or Workflow Task module was found in the inspected integration points.

**Implementation rule:** Do not infer a role-to-permission matrix from job titles. Before adding workflow grants, the authorized project owner must confirm who may view, create, assign, edit, review, approve, and manage tasks. Finance and safeguarding-related task visibility must be separately restricted. Until that decision is recorded, new workflow permissions remain ungranted and the module must not be exposed as operational.

**Current status:** This section documents verified integration constraints only. It does not modify PHP authorization code, create database tables, run migrations, or authorize a Production change.
