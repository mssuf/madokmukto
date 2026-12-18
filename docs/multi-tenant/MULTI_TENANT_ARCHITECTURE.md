# Multi-Tenant Multi-Website Architecture

**Status:** Phase 1 proposal — review required; not implemented  
**Baseline:** `main` at `bf7ab215058b40908d2b0bef0688f8ec47e81f41`  
**Primary:** `madokmuktofoundation.com`  
**Initial development tenant:** `onik.madokmuktofoundation.com`

## 1. Goals and non-goals

Provide one canonical Admin Panel and one authentication system for a growing number of independently configured public websites. Each website has its own hostname, document root, public content, settings, media namespace, database boundary, deployment target and QA status.

Phase 1 is architecture and schema design only. It does not create DNS records, hosting directories, databases, secrets, migrations, code changes on `main`, or deployments.

## 2. Verified baseline facts

- The repository default branch is `main`; the audited baseline SHA is recorded above.
- `includes/db.php` loads one private `config/config.php` and returns one PDO connection.
- `admin_pdo()` in `includes/admin_auth.php` caches that connection.
- `admin_users` is the existing central-looking account table, with a unique email and a fixed role enum: `super_admin`, `admin`, `editor`, `accounts`, `reviewer`.
- `admin_role_can()` contains a static permission-to-role allowlist; `admin_require_permission()` enforces it at the route boundary.
- `site_settings` is currently global key/value storage; public settings, navigation and homepage rendering read the same configured database.
- Existing content tables include `pages`, `news_posts`, `activities`, `notices`, homepage revision/publication tables, menu tables and media tables.
- Existing audit, backup, community/locality, finance, donations and visitor analytics modules also use the single configured database.
- `config/config.example.php` contains one database profile example. Actual `config/config.php` is private and was not read.
- Current HostNin FTPS workflow deploys `main` to FTP `server-dir: ./` and smoke-tests only the primary domain. It does not select or verify the onik document root.
- `.cpanel.yml` describes a repository directory as the live document root. The actual hosting mapping and FTP account root were not independently verified.

## 3. Recommended topology

Use a **central control plane plus one isolated content database per website**.

- The existing primary database initially remains the control-plane database and the Primary Website's content database. This avoids an immediate migration or split of the live system.
- The Development Website receives a separate database and private connection profile, after HostNin database capacity and credentials are verified.
- Future websites receive their own database/profile where hosting limits allow.
- Central Admin authentication and the Website Registry always use the control-plane connection.
- Tenant content operations use a tenant-selected PDO connection. No request may select a database using an arbitrary client-supplied hostname, database name or credential.

This hybrid first step preserves the current Production database while keeping the new development tenant's content separate. A later control-plane database extraction can be considered only as a separately reviewed migration.

### Canonical Admin URL

Use `https://madokmuktofoundation.com/admin/` as the canonical Admin Panel host. A request to `onik.madokmuktofoundation.com/admin/` should redirect to the canonical Admin URL rather than create a second independent Admin session. This avoids broad cross-subdomain session cookies and duplicate Admin deployments.

The Admin Website Selector changes the active tenant context after server-side authorization. The selected website is never trusted from a query parameter alone.

## 4. Request and tenant resolution

1. Read the request host from the web server's trusted host value.
2. Normalize case and remove an optional trailing dot; reject malformed hostnames.
3. Resolve the exact hostname against active `website_domains` rows.
4. Require exactly one active website match.
5. Ignore untrusted `X-Forwarded-Host` and similar headers unless a known trusted proxy is explicitly configured.
6. Resolve the tenant's environment and configuration profile from server-side registry/configuration.
7. For public requests, obtain the matching tenant database connection and load only that tenant's settings/content.
8. For Admin requests, authenticate centrally, validate the requested website membership/permission, then obtain the tenant connection.
9. Unknown, disabled, unverified or ambiguous domains fail closed; never fall back to the Primary tenant.

## 5. Database connection boundaries

Introduce explicit interfaces in a later implementation phase:

- `central_pdo()`: account, registry, domain, global permission and central audit operations.
- `tenant_pdo($websiteId)`: content and operational data for the authorized website.
- `admin_pdo()`: compatibility alias during staged refactoring only; must not silently mean both central and tenant data.

Connection profile references are stored in the registry, but passwords and DSNs are not. Actual secrets remain in private per-deployment configuration/environment settings. A profile is allowlisted by the application; an Admin user cannot submit a DSN or arbitrary filesystem path.

The Primary tenant initially maps to the existing database connection. The onik tenant maps to a separate private database profile. If HostNin cannot provide another database, stop before onboarding and evaluate a fully tenant-keyed shared database as a separate architecture decision.

## 6. Tenant-scoped data

With database-per-tenant isolation, existing tenant tables can be reused without adding `website_id` to every row. The database connection itself is the tenant boundary. Central account and registry tables remain in the control-plane database.

Tenant-scoped groups include:

- Public content: pages, news, activities, notices, homepage revisions/publication, menus, settings.
- Media: gallery metadata, usage/trash and files.
- Community: members, volunteers, locality, household verification, support cases and evidence.
- Finance: donations, payment records, vouchers, accounts, journal entries and adjustments.
- Analytics: visitor events, source attribution and coarse location data.
- Website operations: tenant-specific backup/restore evidence and deployment status.

Do not share private community evidence, financial records, member records or visitor analytics between tenants by default.

## 7. Central Admin and permissions

Retain existing `admin_users` and existing roles initially. Do not change the role enum or current permission grants during Phase 1.

Add website-specific access assignments in a later additive migration. Recommended policy:

- `super_admin`: global website administration.
- Other roles: only websites explicitly assigned to the account.
- Effective permission = existing role grant AND active website assignment AND requested action allowed for that tenant.
- Deny by default when website context, assignment or permission is missing.
- Enforce permissions server-side on every read and write; navigation visibility is not authorization.
- Record actor, website, action, entity, timestamp and outcome in the central audit trail.
- Sensitive actions (tenant registration, database profile binding, production deployment, archive/delete) require explicit confirmation and audit evidence.

The existing `admin_role_can()` function remains the source of current global role grants until a separately tested permission migration is approved.

## 8. Website Registry — proposed logical entities

- `websites`: stable tenant identity, code, display name, environment, lifecycle status and non-secret configuration references.
- `website_domains`: exact hostname, domain role, verification and SSL state.
- `website_admin_access`: per-admin website assignment and access level.
- `website_deployments`: immutable deployment attempt metadata, commit, target, status and verification result.
- `website_audit_events` or an additive nullable `website_id` on central `audit_logs`: tenant context for administrative actions.
- `website_database_profiles` (optional): non-secret profile key and status only; credentials remain outside SQL.

The document root is operational metadata, not a user-controlled file path. Validate it against an explicit server-side allowlist during onboarding/deployment. Do not permit PHP file operations to traverse arbitrary paths supplied from Admin forms.

## 9. Deployment topology

- Primary: existing `main` production workflow remains unchanged until its FTP root and actual live document root are verified.
- onik: a separate development deployment environment, separate FTP credentials/target, separate workflow trigger and smoke-test base URL.
- Future websites: explicit registered deployment environment/target per website; no wildcard upload target.
- Use distinct GitHub Actions Environments and least-privilege credentials per target.
- The workflow must assert an exact allowlisted website ID, expected branch/ref, domain and destination before upload.
- Deployment must not clean-slate or delete tenant uploads, private config, storage, logs or user-generated data.
- A development deployment never publishes to the Primary document root.
- A Primary deployment requires the existing production gate plus a separate approval gate when the new multi-tenant workflow is introduced.

The current workflow's relative `./` FTP destination is not proof of either absolute document root. Obtain a hosting-side mapping confirmation before defining the new deployment secrets.

## 10. Session and cookie policy

- Keep Admin login on the canonical Primary host.
- Use host-only secure, HttpOnly, SameSite cookies; do not set `.madokmuktofoundation.com` as a broad cookie domain by default.
- Regenerate session IDs after authentication and privilege changes.
- Keep strict session mode, CSRF validation and no-store/noindex protections.
- Never copy session identifiers between domains or store bearer tokens in URLs.
- Use server-side website assignment checks on each protected request.

## 11. Operational lifecycle

Website lifecycle states: `pending_setup` → `provisioning` → `active` → `suspended` / `archived`. A website becomes active only after domain, document root, configuration, database connection, SSL and smoke tests are independently verified.

Deletion is not a routine action. Prefer archive/disable. Destructive removal requires backup proof, explicit approval, retention review and a documented rollback/recovery procedure.

## 12. Phase 1 exit criteria

- Architecture and schema reuse review accepted.
- Website Registry ERD and data dictionary reviewed.
- Central vs tenant data boundary agreed.
- Primary/Development database capacity and hosting configuration verified.
- Admin permission matrix approved without changing current permissions.
- Deployment target isolation and rollback plan reviewed.
- No Production migration, deployment, credential change or permission change performed in this phase.
