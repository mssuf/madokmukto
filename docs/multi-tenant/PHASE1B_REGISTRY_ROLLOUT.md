# Phase 1B — Website Registry Migration and Rollback Contract

## Migration 034 scope

The additive central registry migration creates only:

- `websites`
- `website_domains`
- `website_admin_access`
- `website_database_profiles`
- `website_deployments`

It references the existing central `admin_users` identity and the new `websites` table. It does not modify existing tables, content, roles, permissions, sessions, or tenant databases. All DDL uses `CREATE TABLE IF NOT EXISTS`, so replay is structurally idempotent. Registry identity rows are deliberately not seeded: no hostname, Document Root, database profile, or environment may be marked active until independently verified.

The SQL contains no DSN, password, token, private key, FTP credential, arbitrary filesystem path, or user-editable connection string.

## Read-only preview

Run from the repository root in a trusted CLI session after private database configuration is present:

```sh
php scripts/website-registry-migration-preview.php
```

The preview reads MySQL version, expected registry table presence and current foreign keys to `admin_users` from `information_schema`. It never executes SQL from migration 034 and never prints database credentials or the database name. Do not expose this script through HTTP.

## Idempotency and rollback contract

- Apply migration 034 twice on a disposable MySQL database; both runs must succeed.
- Confirm the five tables exist once, expected foreign keys/indexes exist, and no unrelated table or row changed.
- Confirm no registry data is seeded or modified by the migration.
- The rollback strategy for a real environment is **disable/mark the website suspended and preserve its registry/audit/deployment evidence**. Never drop registry tables automatically.
- Dropping the five newly created tables is permitted only in a disposable test database before any records exist, with explicit operator confirmation. This is not the Production rollback procedure.
- Tenant DB actor-FK conversion is a separate tenant-only migration and is not part of migration 034.
- A failed or partially applied Production migration must stop for inspection. Do not run improvised DROP/DELETE statements; prefer a reviewed forward fix or restore from a verified backup.

## Production gates (not met by this branch)

1. Obtain a read-only live schema/FK export from the actual Production database.
2. Verify MySQL version and hosting database capacity.
3. Produce and restore-test a complete database/files backup in isolation.
4. Apply/replay migration 034 on a disposable MySQL instance matching Production.
5. Review the exact SQL preview and registry security review.
6. Obtain a separate explicit Production migration approval.
7. Keep deployment and permission changes out of this migration.

## Website permission contract

The new `WebsiteAccessPolicy` is an additive decision wrapper. The caller must first evaluate the existing `admin_role_can()` result and pass it in. The wrapper can only further restrict access; it cannot grant an action denied by existing RBAC. Non-super-admin users require an active website assignment and an access level sufficient for the action. A super-admin still requires the existing RBAC action check to pass. Unknown roles, access levels and actions are denied.

No Admin route, menu, role enum, role grant or assignment mutation UI is introduced in Phase 1B.
