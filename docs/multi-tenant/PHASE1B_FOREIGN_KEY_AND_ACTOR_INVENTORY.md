# Phase 1B — Foreign Key Inventory and Actor Boundary Decision

**Inspected ref:** `bf7ab215058b40908d2b0bef0688f8ec47e81f41`  
**Scope:** committed `database/schema.sql` and migration files `002`–`033`.  
**Status:** source-level inventory; no live Production schema introspection was performed.

## Central identity

`admin_users.id` is the existing central Admin identity key. Existing login and RBAC remain in the Primary/control-plane database. Tenant databases must not contain password hashes, sessions, login limits or independent login accounts.

## Foreign keys referencing `admin_users(id)`

| Source | Constraint | Actor column | Delete rule |
|---|---|---|---|
| database/schema.sql | fk_audit_admin | audit_logs.admin_user_id | SET NULL |
| database/schema.sql | fk_news_author | news_posts.author_admin_id | SET NULL |
| database/schema.sql | fk_donation_admin | donations.recorded_by | SET NULL |
| database/schema.sql | fk_finance_admin | finance_transactions.recorded_by | SET NULL |
| database/schema.sql / migration 002 | fk_gallery_admin | media_gallery.uploaded_by | SET NULL |
| migration 005 | fk_donation_channel_admin | donation_channels.updated_by | SET NULL |
| migration 005 | fk_donation_submission_admin | donation_submissions.reviewed_by | SET NULL |
| migration 006 | fk_campaign_created_admin | campaigns.created_by | SET NULL |
| migration 006 | fk_campaign_updated_admin | campaigns.updated_by | SET NULL |
| migration 007 | fk_household_collector | household_support_cases.collected_by | SET NULL |
| migration 007 | fk_household_reviewer | household_support_cases.reviewed_by | SET NULL |
| migration 007 | fk_support_creator | community_support_records.created_by | SET NULL |
| migration 007 | fk_issue_reporter | development_issues.reported_by | SET NULL |
| migration 007 | fk_issue_reviewer | development_issues.reviewed_by | SET NULL |
| migration 013 | fk_issue_status_history_actor | development_issue_status_history.changed_by | SET NULL |
| migration 014 | fk_issue_progress_actor | development_issue_progress_updates.updated_by | SET NULL |
| migration 015 | fk_issue_inspection_actor | development_issue_inspections.created_by | SET NULL |
| migration 016 | fk_issue_evidence_actor | development_issue_evidence.uploaded_by | SET NULL |
| migration 017 | fk_household_verification_reviewer | household_verification_history.reviewed_by | SET NULL |
| migration 018 | fk_support_status_history_actor | community_support_status_history.changed_by | SET NULL |
| migration 020 | fk_chart_account_creator | chart_of_accounts.created_by | SET NULL |
| migration 020 | fk_journal_creator | journal_entries.created_by | RESTRICT |
| migration 020 | fk_journal_reviewer | journal_entries.reviewed_by | SET NULL |
| migration 021 | fk_notices_admin | notices.created_by | SET NULL |
| migration 022 | fk_departments_admin | departments.created_by | SET NULL |
| migration 022 | fk_committee_admin | committees.created_by | SET NULL |
| migration 023 | fk_admin_notification_recipient | admin_notifications.recipient_admin_id | CASCADE |
| migration 023 | fk_admin_notification_creator | admin_notifications.created_by | SET NULL |
| migration 026 | fk_homepage_revision_creator | homepage_revisions.created_by | RESTRICT (default) |
| migration 026 | fk_homepage_revision_approver | homepage_revisions.approved_by | SET NULL |
| migration 026 | fk_homepage_publication_admin | homepage_publications.updated_by | SET NULL |
| migration 026 | fk_homepage_history_actor | homepage_revision_history.actor_admin_id | SET NULL |
| migration 027 | fk_media_gallery_trash_admin | media_gallery_trash.deleted_by | SET NULL |
| migration 028 | fk_backup_operations_admin | backup_operations.created_by | SET NULL |
| migration 028 | fk_backup_restore_tests_admin | backup_restore_tests.tested_by | SET NULL |

**Count:** 35 actor foreign-key constraints found in the inspected base schema and migrations (including the gallery definition represented in both the base schema and migration 002 as one logical constraint). This is a source inventory, not a claim that all migrations have been applied on Production.

## Other foreign keys

The inspected migrations also contain internal relationships unrelated to central Admin identity, including locality parent/ward links, household/support/issue history links, audit hash-chain links, accounting chart/journal links, homepage revision links, media usage/trash links, backup restore-test links and locality-import batch links. These remain tenant-local and should be retained when a tenant schema is created. No foreign keys were dropped or altered.

## Final actor-reference decision

1. Primary continues to use the existing `admin_users` table and its current foreign keys. No Primary schema change is required for this decision.
2. Each separate tenant database gets a minimal `tenant_admin_actors` reference table keyed by the immutable central `admin_users.id`. It contains only the central ID, a non-sensitive display-name snapshot, active/inactive state and sync timestamp. It must never contain email/password hash, login credentials, session state, role grants or authentication secrets.
3. Tenant-owned actor columns reference this tenant-local table, not a cross-database table. The tenant provisioning migration must replace each listed FK in that tenant DB only, preserving each original column's nullability and delete semantics. The `RESTRICT` rules on journal creator and homepage revision creator must remain restrictive; notification recipient remains a deliberate tenant-local cascade.
4. Central identity remains authoritative. Actor-reference synchronization is a privileged server-to-server process, idempotent, audited and allowlisted by website. Unknown actor IDs fail closed for new writes; historical rows remain readable with a clearly labelled unavailable actor rather than being silently reassigned.
5. Central website access assignments remain in the control-plane database and are checked before tenant PDO selection. The tenant actor table is attribution/integrity metadata, not an authorization source.

## Database isolation decision

- Primary: existing database remains control plane + Primary content database during rollout.
- Development/onik: separate database; central login and registry still use Primary/control-plane PDO; Development content uses a distinct tenant PDO selected only by the server-side registry.
- Do not clone Primary's authentication tables, password hashes, login/session tables, or production user data into Development.
- Before Development schema import, generate a tenant-specific schema package: remove central-only tables and rewrite the 36 actor FKs to `tenant_admin_actors`; retain tenant-internal FKs. Test against a disposable MySQL 5.7/8.0 database.
- If hosting cannot supply a second database, stop onboarding. A shared database with tenant_id on every tenant-owned row is a separate redesign, not an implicit fallback.

## Tenant-internal foreign keys

The following additional relationships were found in the inspected SQL sources. They do not point to central Admin identity and should remain local to the tenant schema unless a later domain-specific review proves otherwise.

| Source | Constraint | Child column | Referenced table/column | Delete rule |
|---|---|---|---|---|
| database/schema.sql | fk_audit_chain_log | audit_log_chain.audit_log_id | audit_logs.id | CASCADE |
| migration 007 | fk_locality_parent | community_localities.parent_id | community_localities.id | SET NULL |
| migration 007 | fk_household_locality | household_support_cases.locality_id | community_localities.id | SET NULL |
| migration 007 | fk_support_household | community_support_records.household_case_id | household_support_cases.id | CASCADE |
| migration 007 | fk_issue_locality | development_issues.locality_id | community_localities.id | SET NULL |
| migration 011 | fk_household_ward | household_support_cases.ward_id | community_localities.id | SET NULL |
| migration 011 | fk_issue_ward | development_issues.ward_id | community_localities.id | SET NULL |
| migration 013 | fk_issue_status_history_issue | development_issue_status_history.development_issue_id | development_issues.id | CASCADE |
| migration 014 | fk_issue_progress_issue | development_issue_progress_updates.development_issue_id | development_issues.id | CASCADE |
| migration 015 | fk_issue_inspection_issue | development_issue_inspections.development_issue_id | development_issues.id | CASCADE |
| migration 016 | fk_issue_evidence_issue | development_issue_evidence.development_issue_id | development_issues.id | CASCADE |
| migration 017 | fk_household_verification_case | household_verification_history.household_case_id | household_support_cases.id | CASCADE |
| migration 018 | fk_support_status_history_record | community_support_status_history.support_record_id | community_support_records.id | CASCADE |
| migration 020 | fk_chart_account_parent | chart_of_accounts.parent_id | chart_of_accounts.id | RESTRICT |
| migration 020 | fk_journal_line_entry | journal_entry_lines.journal_entry_id | journal_entries.id | RESTRICT |
| migration 020 | fk_journal_line_account | journal_entry_lines.account_id | chart_of_accounts.id | RESTRICT |
| migration 026 | fk_homepage_revision_source | homepage_revisions.source_revision_id | homepage_revisions.id | SET NULL |
| migration 026 | fk_homepage_publication_revision | homepage_publications.revision_id | homepage_revisions.id | SET NULL |
| migration 026 | fk_homepage_history_revision | homepage_revision_history.revision_id | homepage_revisions.id | RESTRICT (default) |
| migration 026 | fk_homepage_history_previous | homepage_revision_history.previous_revision_id | homepage_revisions.id | SET NULL |
| migration 027 | fk_media_gallery_usage_media | media_gallery_usage.media_id | media_gallery.id | CASCADE |
| migration 027 | fk_media_gallery_trash_media | media_gallery_trash.media_id | media_gallery.id | CASCADE |
| migration 028 | fk_backup_restore_tests_backup | backup_restore_tests.backup_id | backup_operations.id | RESTRICT |
| migration 030 | fk_locality_import_candidate_batch | locality_import_candidates.batch_id | locality_import_batches.id | CASCADE |
| migration 032 | unnamed FK | visitor_source_attribution.event_id | visitor_events.id | CASCADE |
| migration 033 | unnamed FK | visitor_approximate_locations.event_id | visitor_events.id | CASCADE |

No internal FK above is a candidate for replacement with the central actor-reference table. These constraints are tenant-owned relationships and must remain within the same tenant database.

## Review limitations

GitHub source inspection cannot prove Production's currently applied migration set, constraint names after manual changes, MySQL version, or live foreign-key state. A later read-only `information_schema` export from the actual database is required before any tenant schema transformation. No Production connection or query was made in this task.
