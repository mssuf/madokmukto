# Multi-Tenant Schema Reuse Review

**Status:** Source review completed against `main`; proposed mapping only.  
**Baseline:** `bf7ab215058b40908d2b0bef0688f8ec47e81f41`

## 1. Existing connection and authentication findings

| Area | Current implementation | Multi-tenant implication |
|---|---|---|
| PDO | `includes/db.php` reads one private config and returns one PDO | Needs explicit central and tenant connection APIs |
| Admin PDO | `admin_pdo()` caches the same single connection | Authentication must remain central; tenant data calls need a separate boundary |
| Admin identity | `admin_users`, unique email, fixed role enum | Reuse centrally; do not duplicate user/password tables per tenant |
| Login/session | `madokmukto_admin` cookie; strict mode, HttpOnly, CSRF helper, role/status rechecked | Keep canonical Admin host; avoid broad parent-domain cookies |
| RBAC | `admin_role_can()` static grants; route-level `admin_require_permission()` | Preserve current grants; add website assignment check as a second authorization layer |
| Settings | `site_settings(setting_key, setting_value)` global key/value | Reuse per tenant database; no cross-site settings table sharing |
| Public settings | `madokmukto_public_site_settings()` reads configured DB | Must resolve hostname before loading tenant settings |
| Pages/news | Existing tables and unique slug keys | Reuse inside each tenant DB; slug uniqueness remains tenant-local |
| Menus/homepage | Existing menu and homepage revision/publication tables | Reuse per tenant DB |
| Media | Existing gallery, usage/trash lifecycle; file paths stored in DB | Separate media root and DB per tenant; protect uploads from script execution |
| Audit | `audit_logs` plus hash-chain tables | Keep central actor identity; add tenant context without breaking hash chain |
| Backup | Backup inventory/restore evidence tables | Add website association in a reviewed additive design |
| Deployment | Main workflow uploads to relative FTP `./` and verifies primary host | Need independent explicit target, credentials, environment and smoke tests |

## 2. Existing table groups and proposed ownership

### Central control plane (reuse existing primary DB initially)

| Existing table | Proposed ownership | Reuse action |
|---|---|---|
| `admin_users` | Global identity | Reuse unchanged in Phase 1 |
| `admin_login_limits` | Global authentication protection | Reuse centrally |
| `audit_logs` | Global administrative audit | Reuse; add tenant context only with hash-chain review |
| `audit_log_chain`, `audit_chain_state` | Global audit integrity | Reuse; preserve canonical hash behavior |
| New `websites`, `website_domains`, `website_admin_access`, `website_deployments` | Control plane | Proposed additive tables |
| New database profile metadata | Control plane | Store reference keys only, never credentials |

### Tenant content and operations (one DB per website)

| Existing table family | Proposed ownership | Reuse action |
|---|---|---|
| `site_settings` | Tenant | Same key/value structure, separate DB per website |
| `pages`, `news_posts`, `activities` | Tenant | Reuse schema and current content lifecycle |
| `notices`, `departments`, `committee_members` | Tenant | Reuse |
| `site_menu_items` | Tenant | Reuse |
| `homepage_revisions`, `homepage_publication`, `homepage_publication_history` | Tenant | Reuse revision/approval/publication flow |
| `media_gallery`, usage and trash tables | Tenant | Reuse metadata; isolate physical files |
| `members`, `volunteers`, contact/community tables | Tenant | Reuse; sensitive personal/community data stays within tenant |
| `community_localities`, import batches/candidates and verification tables | Tenant or shared read-only reference dataset (decision required) | Keep current data in Primary until a separate shared-reference policy is approved |
| `donations`, `finance_transactions`, accounting tables, adjustments | Tenant | Reuse; financial records must never be shared implicitly |
| `visitor_events`, source and location tables | Tenant | Reuse; analytics remain tenant-specific |
| `backup_operations`, restore tests | Tenant operational scope with central index | Add website association only after reviewing restore workflow |
| private evidence metadata/files | Tenant | Isolate both DB records and filesystem storage |

## 3. Reuse decisions

1. **Do not rebuild existing Admin authentication.** Reuse central `admin_users`, login limits and current session validation.
2. **Do not replace current RBAC in Phase 1.** The current role allowlist remains authoritative until a separate access matrix and tests are approved.
3. **Reuse content schema per tenant database.** This avoids a risky mass `website_id` retrofit across every module.
4. **Keep tenant settings separate.** `site_settings` is currently a global key/value table in its configured database; it becomes tenant-local by connection routing, not by changing keys to include a hostname.
5. **Reuse homepage/menu/media workflows.** Each tenant gets its own records and media storage root.
6. **Keep audit identity central.** Add tenant context in a backward-compatible manner and include it in the audit hash design.
7. **Treat community, evidence, finance, donations and analytics as sensitive tenant-owned datasets.**
8. **Do not share locality/community records by default.** A future read-only national reference dataset may be shared through a separately designed data service.
9. **Do not duplicate Admin accounts per site.** The central Admin Panel is the sole identity provider.
10. **Do not store credentials in the registry database.** Use private server config or per-environment secrets.

## 4. Important schema compatibility issue

Many tenant tables currently have foreign keys to `admin_users` (for example content authors, uploaders, donation/finance actors and homepage revision actors). With a separate tenant database, these foreign keys cannot reference the central database.

Before moving any such tables, inventory every FK and choose one of:

- keep a tenant-local, non-login actor reference table keyed by central Admin ID; or
- retain an actor ID column without a cross-database FK, with central identity resolution and explicit orphan-safe behavior.

The first option gives referential integrity inside each tenant DB. The second is simpler but weakens DB-level integrity. This choice must be settled before generating migrations. Existing Production FKs must not be dropped in Phase 1.

## 5. One-DB fallback requirements

If hosting limits prevent separate databases, the alternative requires `website_id` in every tenant-owned table, all unique constraints changed to include it, tenant-safe joins, tenant-aware foreign keys, scoped exports/imports, background jobs and analytics. Every repository query must be audited. A partial implementation is prohibited.

## 6. Unverified inputs required before implementation

- Actual PHP version and enabled PDO/MySQL extensions on HostNin.
- Actual primary and onik document-root mappings.
- FTP account root and whether it can access both target directories.
- HostNin allowance for additional MySQL databases/users.
- Whether the onik domain resolves and has a valid SSL certificate.
- Existing Production schema/migration inventory and verified backup/restore evidence.
- Whether Admin access to all websites should be restricted by role/assignment (recommended).
