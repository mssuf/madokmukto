# Phase 1C — Tenant Actor Conversion and Registry Integration

**Implementation branch:** `feat/multi-tenant-phase1c-actor-isolation`  
**Dependency:** PR #69 (`feat/multi-tenant-phase1b-registry`)  
**Verified source baseline:** PR #69 head `3e4bf52c35e5021e20644cbae0a86b339501d066`  
**Safety:** offline generation, read-only metadata planning and disposable CI databases only.

## 1. Tenant schema package generator

Run from the repository root:

```sh
python3 scripts/build-tenant-schema-package.py --output /tmp/madokmukto-tenant-package
```

The generator reads `database/schema.sql` and migrations 002–033. It writes:

- `tenant-schema.sql`: ordered source SQL transformed for a separate tenant database, including an initially empty `tenant_database_identity` marker table.
- `manifest.json`: source paths, SHA-256 hashes, statement counts and actor-FK rewrite count.

The package excludes central authentication tables `admin_users` and `admin_login_limits`, and excludes central Website Registry migration 034. It creates `tenant_admin_actors` and rewrites each source FK targeting `admin_users(id)` to the tenant-local actor table. All other source SQL and tenant-internal FK relationships are retained. The generator refuses an unrecognized Admin FK shape or fewer than 35 rewritten references.

This is an offline package builder. It has no PDO/database connection and never executes SQL. Generated packages must be reviewed and applied only to a disposable tenant database in CI until a separate onboarding approval exists.

## 2. Existing tenant actor-FK conversion

`TenantActorMigrationPlanner::build(PDO $tenantPdo)` reads only the selected database's `information_schema` and returns SQL statements; it never executes them.

For each single-column FK to `admin_users(id)`, the plan:

1. Creates `tenant_admin_actors` if absent.
2. Backfills every existing non-null actor ID with an inactive placeholder so historical references are preserved.
3. Replaces the FK target with `tenant_admin_actors(id)`.
4. Preserves the original `ON DELETE` and `ON UPDATE` rules exactly.

It requires an exact `tenant_database_identity` marker for the expected non-Primary website code and refuses any database containing central Website Registry tables. This prevents accidental use against the Primary/control-plane database. It aborts on composite actor FKs, unexpected referenced columns, mismatched actor column types or unsupported referential actions. Tenant-internal FKs are not selected or modified. A second planner run discovers only remaining central actor FKs, making interrupted execution recoverable and a completed run idempotent.

Preview only (never execute the output):

```sh
TENANT_PREVIEW_DSN='mysql:host=...;dbname=...;charset=utf8mb4' \
TENANT_PREVIEW_USER='read_only_user' \
TENANT_PREVIEW_PASSWORD='...' \
php scripts/tenant-actor-migration-preview.php
```

Set `TENANT_PREVIEW_WEBSITE_CODE` to the exact tenant code as well. Use a database account with read-only metadata access for preview. The script is CLI-only and intentionally does not print the database name or credentials. The separate `scripts/tenant-auth-retirement-preview.php` prints a guarded preview of any empty central authentication tables eligible for retirement; it never executes DROP statements.

## 3. Central identity synchronization

`TenantAdminActorSynchronizer` reads only `id`, `name`, and `status` from central `admin_users`, then upserts those attribution fields into one tenant's `tenant_admin_actors`.

- Central Admin remains the only authentication source.
- No password hash, email, session, role, permission or login-limit data is copied.
- Disabled or missing central users are marked inactive in the tenant reference table.
- The tenant actor table is not an authorization source.
- No actor row is deleted during synchronization; historical attribution remains intact.

The sync method is a service contract only. No scheduler, cross-database background job or Production sync has been enabled.

## 4. Host registry to tenant PDO

`TenantRuntimeResolver` composes:

1. Existing exact-host `WebsiteDomainResolver`.
2. Active and verified `WebsiteRegistry` lookup in the central PDO.
3. `TenantDatabaseConnectionManager` lookup by non-secret profile key in private server configuration.

The connection manager fails closed if the website is inactive, the profile key is unknown, the profile's private `website_code` does not match the resolved website, two profile keys share one database endpoint, or a non-Primary website points to the central database endpoint. The tenant actor planner and sync service additionally require the explicit non-Primary database identity marker and reject the central registry database. The Primary website must resolve to the existing central PDO. Other websites get distinct tenant PDO connections. It does not read forwarded-host headers and does not accept DSNs or credentials from registry rows.

These classes are not wired into the current public request bootstrap. No website is activated by this Phase.

## 5. Website permission and cross-tenant boundary

The existing `WebsiteAccessPolicy` remains an additional deny-only gate. The caller must pass the result of the current RBAC decision; this policy can never turn a denied RBAC action into an allowed action. An active website assignment and sufficient website access level are required for non-super-admin users. No role enum, permission grant, Admin account or route has been modified.

Central authorization and website assignment must be checked before tenant PDO selection. A tenant actor reference is not proof of website access.

## 6. Recovery and rollback

- **Interrupted conversion:** rerun the read-only planner. It discovers the remaining `admin_users` FKs and generates only the missing conversion statements.
- **Completed conversion:** do not automatically reverse it. Stop tenant routing and preserve the tenant database and actor references. A reverse conversion would require proof that every tenant actor ID exists centrally and a separately reviewed plan.
- **Package import failure:** discard only the disposable CI database and regenerate from the pinned source commit.
- No Production rollback or automatic DROP/DELETE operation is included. The retirement preview is destructive SQL output and must only be reviewed/applied manually to an approved, verified non-Primary tenant database after a backup; the CI test applies it only to disposable databases.

## 7. CI evidence required

Workflow `.github/workflows/multi-tenant-phase1c.yml` runs:

- PHP 7.0 syntax checks.
- Offline schema package generation and central-table/FK transformation checks.
- SQLite-backed connection separation and deny-by-default website access contracts.
- MySQL 5.7 and 8.0 actor FK conversion, delete/update-rule preservation, internal FK preservation, historical ID backfill, central actor synchronization, interrupted migration recovery and replay.

Passing CI proves the code against disposable test databases only. It does not prove HostNin's MySQL version, live schema, database capacity, Document Root, DNS, SSL or Production migration state.

## 8. Production blockers

1. PR #68 and PR #69 require independent review and explicit merge approval.
2. Obtain a read-only live schema/FK inventory from the real Production database.
3. Verify HostNin can provision a separate Development database and confirm its version/capacity.
4. Independently verify Primary and `onik` DNS, SSL, FTP account root and Document Root mappings.
5. Restore-test a complete backup in isolation.
6. Obtain separate written approval before any Production migration, tenant provisioning, activation or deployment.

No Production database connection, mutation, migration, Admin permission change, hosting configuration change or deployment is authorized by this Phase 1C branch.
