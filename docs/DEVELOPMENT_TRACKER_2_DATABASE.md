# Development Tracker 2.0 — Database Architecture

**Status:** Proposed design only; no schema changes authorized  
**Compatibility:** MySQL/InnoDB, PHP 7.0, utf8mb4

## 1. Design rule

Before creating any table, inspect all migrations and the live approved read-only schema inventory. A table name match alone is insufficient: compare ownership, semantics, lifecycle, retention, foreign keys and access policy. Do not create parallel issue, audit, backup or migration-ledger systems.

## 2. Confirmed reusable entities

| Existing entity | Reuse in Tracker 2.0 | Boundary |
|---|---|---|
| `development_issues` (migration 007) | Bug/issue register and issue linkage | Do not create tracker_issues. Verify current columns and workflow before extending. |
| `development_issue_status_history` (013) | Issue state history | Issue-specific; do not treat as universal feature status history without review. |
| `development_issue_progress_updates` (014) | Issue progress notes | Not a substitute for feature/task lifecycle history. |
| `development_issue_inspections` (015) | Issue inspection records | Keep issue domain semantics. |
| `development_issue_evidence` (016) | Issue attachments/evidence | Do not store secrets; record-level authorization required. |
| `audit_logs`, `audit_log_chain`, `audit_chain_state` (existing schema/migrations) | Security-sensitive actor/action audit | Use central audit writer; never duplicate audit tables. |
| `backup_operations`, `backup_restore_tests` (028) | Backup metadata and isolated restore-test records | Metadata does not prove an archive exists; retain evidence distinction. |
| `schema_migrations` | Existing migration ledger | Do not introduce a second migration registry. |
| Existing Admin users/roles/permissions | Actor references and authorization | Foreign keys must match actual key types and deletion rules. |

## 3. Proposed minimal Tracker entities

Names below are design candidates, not instructions to create migrations. Confirm absence and relationships first.

- `development_tracker_modules`: stable module key, bilingual labels, description, owner, scope, active flag, sort order.
- `development_tracker_features`: module reference, stable feature key, title/description, priority, approval flag, lifecycle state, target date, acceptance criteria and timestamps.
- `development_tracker_tasks`: feature reference, task title, assignee, priority, state, due date and timestamps.
- `development_tracker_dependencies`: directed task/feature dependency with cycle prevention at service layer.
- `development_tracker_status_history`: entity type/id, old/new state, reason, actor and timestamp; append-only.
- `development_tracker_evidence`: evidence type, source system, external identifier/URL, commit SHA, workflow/run/job IDs, captured timestamp, result, freshness, safe summary and verifier. No credential, cookie, private response body or raw secret.
- `development_tracker_integrations`: provider, enabled state, last success/failure, cursor/checkpoint, freshness and safe error code. Tokens remain in private server configuration, not DB.
- `development_tracker_approvals`: target entity, approval type, decision, reason, actor and timestamp; immutable decisions, later decisions supersede rather than overwrite.
- `development_tracker_notifications`: recipient, event, delivery status and timestamps; avoid storing sensitive evidence payloads.
- `development_tracker_releases`: version/tag, commit SHA, PR reference and release notes reference.
- `development_tracker_deployments`: release/commit, environment, workflow run, deployment status, start/end and evidence references. Deployment evidence does not imply Production verification.
- `development_tracker_test_runs`: test suite, commit SHA, environment, status, counts, run URL and timestamp.

Do not create separate Tracker issue, audit, backup, migration or security-event tables. Security findings may be represented as issue records plus typed evidence and approval metadata unless a reviewed requirement proves otherwise.

## 4. Key constraints

- InnoDB, utf8mb4_unicode_ci; timestamps stored consistently in UTC.
- Stable unique keys for module and feature identifiers.
- Foreign keys to existing Admin actor table only after confirming exact primary-key type.
- Use restrictive deletion for referenced approved features/evidence; prefer archive/deprecate to hard delete.
- Status history and approvals are append-only from application perspective.
- Add indexes for module/state/priority, feature/task parent, external provider+identifier, commit SHA, run ID, environment+date and evidence target.
- Enforce dependency cycle detection in application service and add a bounded depth guard.
- Avoid JSON column dependence for core relationships; PHP 7.0 and MySQL version compatibility must be checked before using JSON.

## 5. Evidence and freshness model

Evidence record must distinguish: source observed, time observed, commit SHA, environment, result, source URL/reference and verification method. Suggested freshness defaults are configurable: CI/PR checks 30 minutes while active and 24 hours after completion; deployment state 24 hours; Production smoke 6 hours; manual authenticated acceptance 30 days or until relevant code changes. Stale evidence becomes “stale/unknown”, never silently successful.

## 6. Migration strategy

1. Capture approved read-only schema inventory and migration ledger.
2. Produce ERD and duplicate/semantic comparison.
3. Review exact DDL, indexes, FK types, rollback/forward-recovery and PHP 7.0 compatibility.
4. Run isolated MySQL fresh-install and upgrade/replay tests.
5. Obtain explicit approval before any Production migration.
6. Use the existing `admin/database-update.php` allowlisted migration runner; never bypass it.
7. After approved deployment, run read-only preflight and verify actual schema state.

No migration SQL is included in this design document. No database changes were made.

 
## 7. Conceptual ERD and definitive reuse matrix (review snapshot 2026-12-17)

The following ERD is conceptual and intentionally separates Tracker planning records from the existing issue, audit, backup and migration domains. It is not executable DDL and does not assert Production presence.

```mermaid
erDiagram
  ADMIN_USERS ||--o{ TRACKER_MODULES : owner_reference
  TRACKER_MODULES ||--o{ TRACKER_FEATURES : groups
  TRACKER_FEATURES ||--o{ TRACKER_TASKS : contains
  TRACKER_FEATURES ||--o{ TRACKER_ISSUE_LINKS : linked_feature
  DEVELOPMENT_ISSUES ||--o{ TRACKER_ISSUE_LINKS : linked_issue
  TRACKER_FEATURES ||--o{ TRACKER_DEPENDENCIES : polymorphic_endpoint
  TRACKER_TASKS ||--o{ TRACKER_DEPENDENCIES : polymorphic_endpoint
  TRACKER_FEATURES ||--o{ TRACKER_STATUS_HISTORY : polymorphic_target
  TRACKER_TASKS ||--o{ TRACKER_STATUS_HISTORY : polymorphic_target
  TRACKER_FEATURES ||--o{ TRACKER_EVIDENCE : polymorphic_target
  TRACKER_TASKS ||--o{ TRACKER_EVIDENCE : polymorphic_target
  TRACKER_FEATURES ||--o{ TRACKER_APPROVALS : polymorphic_target
  TRACKER_TASKS ||--o{ TRACKER_APPROVALS : polymorphic_target
  TRACKER_INTEGRATIONS ||--o{ TRACKER_EVIDENCE : source_reference
  TRACKER_RELEASES ||--o{ TRACKER_DEPLOYMENTS : release_reference
  TRACKER_RELEASES ||--o{ TRACKER_TEST_RUNS : tested_release
  ADMIN_USERS ||--o{ TRACKER_STATUS_HISTORY : actor_reference
  ADMIN_USERS ||--o{ TRACKER_APPROVALS : actor_reference
```

Legend: TRACKER_* entities are proposed candidates only. DEVELOPMENT_ISSUES, AUDIT_LOGS, BACKUP_OPERATIONS and SCHEMA_MIGRATIONS are existing domains to reference/reuse; the diagram does not create parallel versions. The exact foreign-key columns and cardinalities must be reconciled against full DDL before any migration.

### Reuse decision matrix

| Domain | Existing source | Decision | Restriction |
|---|---|---|---|
| Issues/bugs | migration 007 `development_issues` | Reuse and link | Do not create tracker issue table |
| Issue lifecycle | migrations 013–016 | Reuse for issue-specific history/progress/inspection/evidence | Not universal Feature/Task history without semantic fit |
| Audit | base schema `audit_logs`, audit chain tables and central writer | Reuse | No tracker audit table |
| Backup | migration 028 `backup_operations`, `backup_restore_tests` | Reuse as backup metadata/test evidence | Archive existence and restore must be independently evidenced |
| Migration ledger | existing `schema_migrations` and allowlisted runner | Reuse read-only | No tracker migration ledger; never bypass runner |
| Admin identity | `admin_users` and central auth | Reuse | Confirm PK type before FK |
| Feature/Task lifecycle | no confirmed universal equivalent | Proposed Tracker-specific history only after full consumer/schema comparison | Append-only, actor, reason, UTC timestamp |
| External observations | no confirmed canonical Tracker evidence entity | Proposed evidence/integration records | Read-only provider data, provenance and freshness required |

The source-level review confirms migration 007 creates `development_issues`, with migrations 013–016 extending that issue domain. Production migration application remains unverified. This is a repository-source matrix, not a live schema inventory.


### Freshness contract clarification

- PR/check status: poll every 30 minutes while active; completed evidence is current for up to 24 hours unless superseded by a new commit/run.
- Deployment environment state: 24 hours; historical deployment remains immutable but is not proof of current health.
- Production smoke: 6 hours for current-health display.
- Authenticated manual acceptance: 30 days or until relevant code, permission, schema or configuration changes.
- Read-only DB preflight: 24 hours for observation only; no migration inference.
- Security review: 30 days or until relevant code/dependency/config changes.
- Backup restore proof: 90 days or until backup format, key, storage or restore process changes.
- Expired evidence becomes Stale/Unknown and cannot authorize a lifecycle transition. Newer evidence supersedes, never edits, the prior record.


## 8. ERD relationship validation and semantic caveats — Continuation 07

The Mermaid ERD is a **conceptual association diagram**, not a physical foreign-key specification. The following links are logical references only and must not be implemented as direct foreign keys without a reviewed schema design:
- `DEVELOPMENT_ISSUES` ↔ Tracker Features: link-table or typed reference is still to be designed; issue records remain owned by the existing community issue domain.
- `AUDIT_LOGS` → Tracker entities: the existing audit writer stores generic entity type/ID references; it is not a parent-child FK from audit_logs to features.
- `BACKUP_OPERATIONS` → Tracker Evidence: evidence references backup metadata IDs and external archive/restore proof; the metadata row is not an archive object.
- `SCHEMA_MIGRATIONS` → Tracker Evidence: evidence records an observed migration version/read-only preflight result; do not add a foreign key into the migration ledger.
- `TRACKER_DEPENDENCIES`: model both source and target entity type/ID explicitly (or use typed feature/task FK columns); enforce no self-dependency and cycle rejection. The earlier diagram's simple one-to-many lines do not fully express this directed graph.

Confirmed migration semantics:
- Migration 007 creates `development_issues`; migrations 013–016 add issue-specific status history, progress updates, inspections and evidence.
- Migration 028 creates backup operation/restore-test metadata. It does not itself store or prove an encrypted archive.
- Existing audit tables and the central audit writer remain the canonical audit system.
- Existing `schema_migrations` and `admin/database-update.php` remain the canonical migration ledger/runner.

No canonical existing universal Module/Feature/Task/Approval/evidence-provider registry was confirmed in the inspected source. Tracker-specific entities remain candidates only. Production schema presence remains unverified; do not infer it from repository migration files or CI MySQL tests.

### ERD acceptance status

- Conceptual entity separation: reviewed at source level.
- Existing issue/audit/backup/migration semantic reuse: source-level confirmed with boundaries above.
- Physical FK cardinalities, exact key types, deletion behavior and polymorphic reference implementation: **NOT APPROVED / NOT IMPLEMENTABLE YET**.
- Production inventory: **NOT VERIFIED**.


## 9. Continuation 08 — migration relationship and ERD source validation

The repository migration directory contains migrations 002–033 (32 migration files; no migration 001 in this directory). The following source-level relationships were checked directly:

| Source | Confirmed table / column relationship | Meaning |
|---|---|---|
| 007 | `community_localities.parent_id → community_localities.id` | Self-referencing locality hierarchy; ON DELETE SET NULL |
| 007 | `household_support_cases.locality_id → community_localities.id` | Household locality; SET NULL |
| 007 | `community_support_records.household_case_id → household_support_cases.id` | Support record belongs to case; CASCADE |
| 007 | `development_issues.locality_id → community_localities.id` | Issue locality; SET NULL |
| 013–016 | `development_issue_id → development_issues.id` | Issue history/progress/inspection/evidence; CASCADE |
| 013–016 | actor columns → `admin_users.id` | Actor references; SET NULL |
| 019 | `audit_log_chain.audit_log_id → audit_logs.id` | Hash-chain metadata; CASCADE; canonical audit log remains `audit_logs` |
| 028 | `backup_restore_tests.backup_id → backup_operations.id` | Restore test metadata; RESTRICT |
| 030 | `locality_import_candidates.batch_id → locality_import_batches.id` | Preview candidates belong to batch; CASCADE |
| 032–033 | `visitor_event_sources.event_id` and `visitor_event_locations.event_id → visitor_events.id` | One-to-one event attribution/location extension; CASCADE |

Migration 029/031 extend the existing `community_localities` locality type/source-code model; they do not establish a separate national locality master table. Migration 030's preview candidates remain separate from canonical `community_localities` until an approved import workflow. Migrations 032/033 extend analytics through separate event-keyed tables and do not store visitor IP addresses in the location table.

### ERD corrections and limits

- Removed misleading direct parent-child lines from `AUDIT_LOGS`, `BACKUP_OPERATIONS` and `SCHEMA_MIGRATIONS` to Tracker records. Those are provenance references / generic entity references, not verified direct foreign keys.
- Added an explicit conceptual issue-link association to show a many-to-many association without duplicating the issue register. The proposed link-table name is a design candidate, not an existing table.
- Dependency, status-history, evidence and approval targets may be polymorphic. The diagram shows conceptual associations only; the physical model must define typed references or separate link tables and enforce referential integrity.
- All existing foreign keys listed above are source-verified repository DDL relationships. They do not prove that these migrations have been applied in Production.
- Physical Tracker PK/FK types, cardinalities and deletion behavior remain **NOT APPROVED**. No DDL or migration was created.


## 10. Evidence revocation and retention semantics — Continuation 08

Proposed evidence storage must preserve original evidence and add an append-only revocation event (either a dedicated event table or the approved evidence history model). Required fields: evidence reference, reason code, safe explanation, actor, UTC timestamp, approval/decision reference and successor evidence reference where applicable. Do not overwrite the original result, source identifier, commit SHA or captured timestamp.

Revoked evidence is excluded from completion and release gates immediately. Any approval or Production Verified state that depended on it becomes invalidated/reopened pending fresh independent verification. Retain revoked evidence and decision history under the approved retention policy; access remains restricted and auditable. Exact schema shape and retention duration remain subject to privacy/legal review and approval.
