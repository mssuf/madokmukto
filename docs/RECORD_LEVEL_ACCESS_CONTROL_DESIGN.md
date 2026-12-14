# RED TEAM — Record-Level Access Control Design (Phase 0)

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Status:** Design proposal only — not approved for runtime enforcement  
**Date:** 2026-12-14

## 1. Mission and safety boundary

Define a safe, testable path from the current role-wide Admin permissions to least-privilege record-level access for Community Data, private evidence, and Finance receipts.

This document is a source-informed design proposal. It does not change permissions, database schema, records, public pages, Admin UI, or production behavior. No assignment semantics are assumed to be approved merely because a proposal appears here.

## 2. Verified current-state facts

- Admin identities use the existing five-role model: `super_admin`, `admin`, `editor`, `accounts`, and `reviewer`.
- The central permission resolver is deny-by-default for unknown roles and permission names.
- The current RBAC contract contains **44** explicit allow/deny cases.
- Community Data uses locality records, household cases, development issues, inspections, progress history, and private evidence. Household and issue records carry locality relationships; evidence is attached to a development issue.
- The Community Data route currently permits role-wide reads under `community.view`; action checks use `community.manage` and `community.verify`.
- The evidence download route checks `evidence.view`, validates stored filename/MIME/path/size/hash, and writes an audit event. It does not currently apply a locality or case assignment filter.
- The receipt route checks `finance.view` and retrieves a donation by receipt number. A separate receipt-specific permission or donor/record ownership scope is not currently established by the inspected route.
- Existing source-level contracts do not prove authenticated runtime authorization or database transaction behavior.

## 3. Proposed additive scope model — pending owner approval

Do not add these tables until the Foundation approves the business rules and a staging migration plan.

### A. Locality assignment

Proposed table concept: `admin_user_locality_assignments`

Candidate fields:
- `id`
- `admin_user_id` → `admin_users.id`
- `locality_id` → `community_localities.id`
- `scope_mode` — exact locality or include descendants
- `assigned_by` → `admin_users.id`
- `starts_at`, `ends_at` (nullable)
- `status` (active/revoked)
- `created_at`, `updated_at`

Required constraints:
- Unique active assignment for the same user/locality/scope combination.
- Foreign keys and indexes for user, locality, status, and effective dates.
- No implicit assignment from a user's name, phone, profile area, or role.
- Revocation must be auditable and must take effect on the next protected request.

### B. Case assignment

Proposed table concept: `admin_user_case_assignments`

Candidate fields:
- `id`
- `admin_user_id` → `admin_users.id`
- `case_type` and `case_id` (or separate typed foreign-key tables if polymorphic references are not accepted)
- `assigned_by`
- `starts_at`, `ends_at`
- `status`
- `created_at`, `updated_at`

A typed relational design is preferred over an unenforced polymorphic foreign key if the existing schema supports separate assignment tables cleanly. Case assignment must never grant access to a different case type by ID collision.

### C. Scope evaluation

Proposed evaluation order:
1. Authenticate the Admin account and re-check active status.
2. Check the existing route/action permission.
3. Resolve the requested record from the database using a prepared query.
4. Determine the record's authoritative locality and/or case relationship from stored foreign keys.
5. Apply the approved global-role bypass or active assignment rule.
6. Deny by default if the record is missing, assignment is inactive/expired, locality ancestry is invalid, or scope cannot be resolved.
7. Audit denied sensitive access without leaking record contents to the requester.

Do not trust locality IDs, case IDs, hidden form fields, query-string parameters, or client-side visibility as proof of assignment.

## 4. Role policy decisions requiring explicit approval

The following are proposals, not current grants:

| Role | Proposed Community scope | Required decision |
|---|---|---|
| `super_admin` | Global administrative bypass | Confirm whether bypass is unconditional and audited |
| `admin` | Global or assigned locality/case scope | Choose global administrator or least-privilege assignment |
| `editor` | Assigned locality/case only for management actions | Confirm whether editors may manage household/case records |
| `reviewer` | Assigned locality/case only for verification actions | Confirm who assigns reviewers and whether case assignment overrides locality scope |
| `accounts` | No Community access unless separately approved | Confirm any operational need |

Do not silently narrow existing access: current users may rely on role-wide visibility. Before enforcement, inventory active accounts and obtain approved assignments for every account that needs access.

## 5. Finance receipt scope — unresolved governance choice

The current schema records donation donor information and the Admin user who recorded a donation. The inspected receipt route does not establish a donor-owner relationship or a finance-unit assignment model.

Choose and document one approved policy before implementation:

- **Finance-unit scope:** access follows an explicitly assigned finance unit or organization-wide finance responsibility.
- **Creator/recorder scope:** access is limited to the Admin who recorded the donation plus explicitly authorized finance reviewers.
- **Donor-consent scope:** access is mediated by a verified donor identity/claim workflow; a receipt number alone is not authentication.
- **Hybrid scope:** define exactly which role may view all receipts, which may view assigned records, and how corrections/reviews work.

A receipt number is an identifier, not an authorization secret. Do not expose private donor data through guessable or enumerable receipt numbers. Do not add a new receipt permission or deny existing Finance users until the owner approves the policy and migration/backfill plan.

## 6. Migration and rollout safeguards

1. Create a staging clone and a verified backup/restore point.
2. Confirm actual deployed migration versions; never infer installation from repository files.
3. Add assignment schema only after policy approval.
4. Backfill only from authoritative, reviewed records. Never infer assignments from free-text area fields.
5. Run a dry-run report showing every Admin account that would lose or retain access.
6. Test active, expired, revoked, duplicate, missing, cross-locality, and cross-case assignments.
7. Test parent-locality and descendant rules against actual locality hierarchy data.
8. Add server-side checks to list, detail, update, verification, inspection, progress, and evidence-download queries.
9. Confirm audit events and denied responses do not disclose sensitive household or donor data.
10. Enable enforcement in staging first. Keep production behavior unchanged until acceptance and rollback are approved.

## 7. Required automated and authenticated tests

### Static/source contracts
- Every protected record query uses prepared statements.
- Every record-level mutation checks route permission and record scope server-side.
- Evidence download resolves the evidence → issue → locality chain before streaming.
- Receipt access applies the approved Finance policy before rendering donor fields.
- No hidden-button or navigation-only authorization.
- Unknown scope, invalid ancestry, revoked assignment, and expired assignment deny by default.

### Authenticated staging matrix
- All five existing roles.
- Assigned and unassigned locality.
- Parent locality and descendant locality.
- Assigned and unassigned household case.
- Assigned and unassigned development issue.
- Evidence attached to assigned and unassigned issues.
- Finance receipt access under each approved Finance policy.
- Direct URL, altered IDs, cross-record ID substitution, and stale session.
- Successful and denied access audit behavior.
- No production records used or changed.

## 8. Acceptance gates

- [ ] Foundation approves Community role/scope policy.
- [ ] Foundation approves Finance receipt scope.
- [ ] Assignment ownership and revocation workflow defined.
- [ ] Staging schema and migration replay pass.
- [ ] Backfill dry-run reviewed.
- [ ] Positive/negative authenticated tests pass for all five roles.
- [ ] Evidence and receipt privacy tests pass.
- [ ] Audit and rollback tests pass.
- [ ] Issue #7 evidence attached and reviewed.

## 9. Explicit non-goals

- No production permission changes.
- No production database migration or data mutation.
- No broad role grant expansion.
- No guessed user-to-locality assignments.
- No public homepage or Admin interface redesign.
- No change to existing routes, schema, or feature behavior in this design-only mission.
- No PR merge or deployment.

## 10. Decision

**Design artifact complete; implementation is blocked on policy approval and authenticated staging access.** Continue Phase 0 with non-destructive source audit and staging QA preparation. Phase 1 Admin Website Settings/Builder work must not begin until Phase 0 acceptance is complete.


## 11. Follow-up source audit — locality and evidence relationship (2026-12-14)

The following facts were rechecked against migrations 007, 011, 016 and the current Community Data / evidence-download routes on the PR branch:

- `community_localities` is a self-referencing hierarchy through `parent_id`; locality type includes municipality, union, ward, village and neighbourhood.
- `household_support_cases` and `development_issues` each carry `locality_id` and (from migration 011) an independently stored nullable `ward_id`. Both columns have foreign keys to the locality table, but the database foreign keys alone do not prove that the selected ward belongs to the selected locality. The current Community Data write path performs an application-level root/ward consistency check.
- The current root resolver in `admin/community-data.php` examines a locality and at most two ancestors. The currently supported locality creation rules constrain the hierarchy, but a future assignment evaluator must not silently assume that every imported or manually repaired row obeys those rules. It must validate ancestry, detect cycles/invalid parents and fail closed.
- `development_issue_evidence.development_issue_id` has a foreign key to `development_issues.id`. Therefore evidence scope can be derived from the parent issue and its authoritative locality/ward relationship; a separate free-form locality field on evidence would create a second, potentially conflicting source of truth.
- The current evidence download endpoint authenticates and checks `evidence.view`, validates private storage path, MIME, size and SHA-256, and records an audit event. It does not yet join the evidence row to its issue and apply a locality/case assignment predicate.
- The Community Data page currently retrieves recent household, issue and evidence rows across all localities for roles with the relevant route/action permissions. This is the existing role-wide behavior; no locality/case assignment filter is currently enforced.

## 12. Refined assignment architecture — still design-only

No schema or enforcement is authorized by this source audit. If the Foundation approves record-level scoping, prefer additive, typed relationships over a polymorphic `case_type + case_id` assignment table:

1. **Locality assignment:** `admin_user_locality_assignments`, with a real FK to `admin_users` and `community_localities`, assigner, effective dates, active/revoked state, reason/reference, timestamps and auditable revocation metadata. Define whether an assignment to a union includes all descendant wards/villages, and whether a ward assignment includes villages beneath that ward.
2. **Household case assignment:** `admin_user_household_case_assignments`, with FKs to `admin_users` and `household_support_cases`.
3. **Development issue assignment:** `admin_user_development_issue_assignments`, with FKs to `admin_users` and `development_issues`. Evidence inherits the issue's scope through its mandatory `development_issue_id` FK; it must not be independently assigned to a contradictory locality.
4. **Single authorization service:** centralize route permission + record resolution + approved scope evaluation + audit. List queries must filter in SQL before rows are loaded; detail/download/mutation routes must independently re-check the same record scope. UI hiding is not an authorization boundary.
5. **Fail-closed integrity:** reject missing/inactive locality, invalid/cyclic ancestry, mismatched ward/locality, missing parent issue, revoked/expired assignment and unresolvable record scope. Existing rows with NULL locality/ward must be inventoried and explicitly remediated or placed in a separately approved exception queue; do not grant access by guessing.
6. **Conflict rules requiring owner decision:** whether direct case assignment grants access outside a user's locality assignment; whether locality assignment is inherited by every case in its subtree; whether `admin` and `super_admin` retain global bypass; who can create/revoke assignments; whether assignment changes require dual approval; and how emergency access is time-limited and audited.
7. **Query implementation:** resolve locality ancestry from stored parent relationships with cycle detection and a documented maximum/recursive strategy compatible with the actual HostNin MySQL/MariaDB version. Do not trust submitted locality/ward IDs as authorization evidence.
8. **Rollout:** additive migration only after policy approval; staging-only migration replay; read-only inventory of accounts and unscoped records; assignment backfill dry-run; positive/negative tests for list, detail, create, update, verify, progress, inspection and evidence download; backup/restore and rollback rehearsal before any production rollout.

## 13. Updated decision and remaining inputs

**Source audit completed; policy and implementation remain unapproved.** The current evidence-to-issue relationship is suitable for inherited evidence scope, but role bypass, locality inheritance, direct case-assignment precedence, unscoped-record handling and assignment governance remain owner decisions. Finance receipt scope remains a separate unresolved policy and must not be inferred from the Community Data model.

Continue non-destructive source review and staging preparation only. No assignment migration, permission change, production data change, merge or deployment is authorized by this document.


## 14. RED TEAM decision — National operating model (recommended baseline)

**Decision status:** Architecture decision recommended by Red Team on 2026-12-14. This is the target policy for implementation planning. It does not itself authorize a production migration, change existing permissions, or grant any Admin account new access.

### 14.1 Organization and geographic model

Madokmukto Foundation is treated as one national organization operating throughout Bangladesh. Community Data must not be permanently tied to Gauripur, Mymensingh, Mawha Union, or any single pilot locality.

Adopt one canonical geographic hierarchy:

`Bangladesh → Division → District → Upazila/Thana → Union or Municipality → Ward → Village/Neighbourhood`

- Use one canonical locality tree for the whole country; do not create separate, disconnected locality lists for each module.
- A parent assignment includes its descendants by default: Bangladesh includes all divisions and localities; a district includes its upazilas and lower levels; a union/municipality includes its wards and villages; a ward includes its villages/neighbourhoods.
- Exact-only assignment is available when a role must be limited to one locality node.
- The hierarchy must support both Union Parishad and municipality/city-corporation areas. Do not force urban localities into a union-only structure.
- Preserve existing locality IDs and records. Any missing national levels or locality-type support must be introduced additively, with migration replay and parent/child integrity tests. Do not rewrite or renumber existing locality data.
- A national root record and authoritative Bangladesh administrative reference data should be established through a reviewed, idempotent seed/import process; do not fabricate localities or infer parentage from free text.

### 14.2 Authorization rule: capability × geographic scope

Every protected action must pass both independent checks:

1. **Capability:** the existing role/permission system says the user may perform the action (view, create, edit, verify, manage, finance, etc.).
2. **Scope:** the authenticated user has an active assignment covering the target record's authoritative locality, or an explicit narrowly-scoped case assignment.

A geographic assignment never grants a capability the role does not have. A role never grants access to every locality merely because the user has that role. List queries must be scoped in SQL; detail, mutation, verification, export, and evidence-download requests must re-check scope server-side.

### 14.3 Recommended role baseline

| Existing role | National target policy |
|---|---|
| `super_admin` | Organization-wide administrative authority across Bangladesh; all sensitive access and privilege changes audited. Keep this role rare and tightly controlled. |
| `admin` | May administer only the geographic jurisdiction explicitly assigned to the account. A national administrator receives an explicit Bangladesh-root assignment; a district administrator receives that district and descendants, etc. No implicit global bypass. |
| `editor` | May create/update only the Community records and content allowed by existing permissions within assigned locality scope; cannot verify/approve unless separately granted by the existing permission policy. |
| `reviewer` | May review/verify only records within assigned locality scope and only the actions already allowed by the role's permissions. |
| `accounts` | No Community household/case/evidence access by default. Finance access is governed by a separate finance-unit scope, not Community locality scope. |

Do not silently change the existing five-role permission matrix during the first implementation. First inventory real accounts and existing role grants; then add scope checks without broadening capabilities. Any change to role capabilities requires a separate regression-tested decision.

### 14.4 Case and evidence assignment

- Phase 1 should use locality assignments as the default operating model. It is simpler to administer nationally and naturally covers routine work in a jurisdiction.
- Add typed direct assignments for a household case or development issue only when cross-jurisdiction specialist work genuinely requires it.
- A direct case assignment grants access to that exact case only, not the entire locality, neighbouring cases, or unrelated records. It may permit access outside the user's normal locality only as an explicit, time-bounded exception.
- Evidence inherits access from its parent development issue. Never grant evidence access through a standalone evidence ID assignment.
- Inspections, progress updates and other child records inherit the parent issue/case scope. Their routes still resolve and verify the parent relationship before returning or changing data.
- Case assignments require a reason, assigner, start/end time, active/revoked state and audit event. No self-assignment. Cross-jurisdiction assignments expire by default and require renewal.

### 14.5 Assignment governance

- A user cannot assign or expand their own scope.
- A jurisdiction administrator may assign only within the jurisdiction they are authorized to administer and may not create a country-wide assignment.
- Bangladesh-wide assignments, role elevation, emergency access, and Finance-wide scope require a separate authorized super-admin approval and an audit record.
- Revocation takes effect on the next protected request. Expired/revoked assignments deny by default.
- Emergency access is time-limited, reason-coded, prominently audited and reviewed after use; it is not a permanent hidden bypass.
- Maintain an auditable assignment history; never overwrite the only evidence of who granted/revoked access and when.

### 14.6 Finance receipt decision

Use a **separate Finance-unit/geographic scope**, not Community locality assignments and not creator-only access.

- Finance staff can view/manage only the finance unit or geographic financial jurisdiction assigned to them, subject to their existing Finance permissions.
- A national Finance officer receives an explicit Bangladesh-wide Finance assignment; a district Finance officer receives the district's Finance scope.
- The original recorder does not retain indefinite access solely because they created a receipt. Record creator remains provenance/audit data, not the authorization rule.
- Donor-facing receipt verification must not reveal private donor information based only on a receipt number. Public verification, if present, should disclose only a minimal non-sensitive validity/status result.
- Finance-wide access, refunds/adjustments, and sensitive donor-data exports require stronger permissions and explicit audit. Do not assume Community locality assignments authorize Finance access.
- Before enforcement, inventory current Finance roles and pages and produce a dry-run showing exactly which accounts/receipts would remain accessible. Preserve current production behavior until the new scope is fully tested and approved for release.

### 14.7 Rollout decision

1. Keep current production behavior unchanged while building the national hierarchy and scope service on the PR branch.
2. Audit existing locality data and current accounts; report missing/invalid parents, null locality links, duplicate assignments and unscoped records without changing them.
3. Confirm HostNin MySQL/MariaDB version and supported recursive-query strategy. Scope evaluation must detect cycles and invalid ancestry and fail closed.
4. Implement additive typed assignment tables and a central authorization service only after schema compatibility review.
5. Add authenticated disposable-MySQL runtime tests for all five roles, national/district/upazila/union/municipality/ward/village scopes, descendants, exact-only assignments, expiry, revocation, cross-jurisdiction case exception, evidence inheritance, and Finance-unit isolation.
6. Produce a no-write account/record access impact report and obtain review before enabling enforcement.
7. Run migration, backup/restore, rollback and responsive/authenticated browser acceptance in isolated staging.
8. Enable production enforcement only through a separately authorized release after all acceptance gates pass.

### 14.8 Red Team conclusion

**Adopt the national hierarchy and capability × scope model as the platform's target architecture. Do not choose either unrestricted role-wide access or a single-union restriction.** This supports nationwide growth while keeping household, evidence and donor information limited to people with a legitimate role and an explicit jurisdiction or case assignment.

This is an architecture decision for the target design, not permission to alter production. Existing accounts, permissions, schema and records remain unchanged until the non-destructive inventory, implementation, tests, and release gates are complete.
