# RED TEAM — No-Write Access Impact Report

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Branch audited:** `red-team/phase-0-dependency-matrix`  
**Audit date:** 2026-12-14  
**Mode:** Source and migration audit only — no production database access, no writes, no permission changes.

## 1. Executive result

The repository contains a five-role Admin model and role-wide Community/Finance permission checks. The locality registry is hierarchical, but there is no implemented Admin-to-locality, Admin-to-household-case, or Admin-to-development-issue assignment relation in the inspected migrations. Therefore the proposed national geographic scope model is not yet enforced at runtime.

**Impact conclusion:** turning on locality restrictions immediately would change access for existing Admin users and could unintentionally block legitimate work. The number and identities of affected production accounts cannot be calculated from source code; production account data was not accessed.

No production behavior was changed by this audit.

## 2. Verified current model

### Admin identities and role permissions

- `database/schema.sql` defines `admin_users.role` as the ENUM values `super_admin`, `admin`, `editor`, `accounts`, and `reviewer`.
- `includes/admin_auth.php` contains the central `admin_role_can()` policy and denies unknown roles/permissions by default.
- Current Community grants:
  - `community.view`: super_admin, admin, editor, reviewer
  - `community.manage`: super_admin, admin, editor
  - `community.verify`: super_admin, admin, reviewer
- Current Finance grants:
  - `finance.view`: super_admin, admin, accounts
  - `finance.journal.create`: super_admin, admin, accounts
  - `finance.journal.review`: super_admin, admin
  - Other Finance permissions are explicitly role-mapped in the same central policy.
- `evidence.view` is granted to super_admin, admin, reviewer.
- `admin/users.php` creates and updates users using the existing role/status fields. The inspected account-management UI does not provide geographic assignment management.

### Locality hierarchy and record relationships

- Migration 007 defines `community_localities` with a self-referencing `parent_id`, locality types municipality, union, ward, village and neighbourhood, and an active flag.
- `household_support_cases.locality_id` and `development_issues.locality_id` reference `community_localities`.
- Migration 011 adds nullable `ward_id` foreign keys to both household cases and development issues. The FK validates that a ward row exists, but does not by itself prove that the ward is a descendant of the selected locality.
- Migration 010 adds provenance and relationship-verification fields. Its comments explicitly avoid treating a parent link as documentary proof of a village-to-ward relationship.
- `development_issue_evidence` references its parent development issue; its locality should be derived through that parent issue, not duplicated as a second independent source.

### Existing access paths

- `admin/community-data.php` checks the role-wide `community.view` permission. The inspected list queries load the latest household and development-issue rows without an Admin locality/case assignment predicate.
- Community mutations use existing `community.manage` and `community.verify` role checks. No separate record-scope evaluator was found in the inspected route.
- `admin/evidence-download.php` checks `evidence.view`; locality/case assignment filtering is not present in the inspected route.
- `admin/receipt.php` checks `finance.view` and retrieves a donation by receipt number. The receipt number is an identifier, not an authorization secret. No Finance-unit assignment check was found in this route.

## 3. Non-destructive access impact assessment

| Existing role | Current source-level Community access | Potential effect of future scope enforcement |
|---|---|---|
| super_admin | View, manage, verify | Must follow the approved, audited national bypass policy |
| admin | View, manage, verify | Must have explicit approved geographic/functional scope unless the approved policy grants a defined exception |
| editor | View and manage | Existing role-wide access would become assignment-limited |
| reviewer | View and verify | Existing role-wide access would become assignment-limited |
| accounts | No Community view grant in the inspected central matrix | Keep Community access denied unless separately approved; Finance scope remains separate |

Finance impact is separate: current Finance role grants remain role-wide in the inspected source. A future Finance-unit scope could affect admin/accounts users and must not be silently enabled as part of Community scope work.

**Unknowns that cannot be resolved from repository source:**
- How many production Admin accounts exist and which roles/statuses they currently have.
- Which users are active and actually use Community or Finance workflows.
- Which localities, cases, or Finance units those users should access.
- Which migrations have actually been applied to the live HostNin database.
- Whether production contains legacy rows with missing, inactive, inconsistent, or unverified locality relationships.

These require a read-only production inventory or a verified sanitized database export, under a separately approved least-privilege process. No credentials or private records are requested in this report.

## 4. Required rollout safeguards

1. Keep current production permissions unchanged.
2. Obtain a verified backup and isolated staging database representative of HostNin MySQL/MariaDB.
3. Inventory production Admin account IDs, roles and active status without exposing passwords, tokens or unnecessary personal data.
4. Inventory locality and record integrity using aggregate counts and exception categories; do not publish household names, phone numbers, notes or donor details.
5. Produce a dry-run report mapping each account to its approved access and listing accounts that would lose or gain access.
6. Resolve missing locality, invalid ancestry, ward/locality mismatch, inactive locality and unverified relationship exceptions before enforcement.
7. Implement typed assignment relations and a single server-side scope evaluator only after the approved policy is reflected in tests.
8. Filter list queries in SQL and independently enforce scope on detail, mutation, verification and evidence-download paths.
9. Keep Finance-unit scope independent and test receipt privacy separately.
10. Run positive and negative authenticated tests for all five roles in isolated staging; retain rollback capability.
11. Do not merge, migrate or deploy to production without the required acceptance evidence and explicit owner authorization.

## 5. Next engineering step

Continue Phase 0 with a read-only source audit of every route/action that reads or mutates Community records, evidence and Finance receipts. Convert the findings into a route-to-permission-to-record-scope matrix and add regression tests for any missing access boundary. In parallel, prepare a disposable MySQL test fixture for locality ancestry, assignment inheritance, invalid relationships and deny-by-default behavior.

## 6. Audit boundary

This is a source-informed impact report, not a live production account inventory and not proof of HostNin runtime behavior. No production database query, write, migration, deployment, PR merge, role change or user assignment was performed.
