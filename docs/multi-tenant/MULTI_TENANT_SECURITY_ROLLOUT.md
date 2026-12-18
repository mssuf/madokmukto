# Multi-Tenant Security Threat Model, Migration and Rollout Plan

**Status:** Proposed; no Production changes authorized or performed.  
**Baseline:** `bf7ab215058b40908d2b0bef0688f8ec47e81f41`

## 1. Threat model

| Threat | Example | Required control | Acceptance evidence |
|---|---|---|---|
| Host-header tenant spoofing | Attacker supplies a forged Host / forwarded-host | Exact allowlisted hostname lookup; trusted proxy list only | Unknown-host and spoofed-header tests fail closed |
| Cross-tenant data access | onik Admin request reads Primary donation/member data | Separate DB connections; authorization before connection selection | Automated negative tests for every tenant data family |
| Tenant IDOR | User changes website_id in URL/form | Resolve selected website server-side and verify assignment per action | Unauthorized tenant selection returns 403 |
| Privilege escalation | Editor edits registry or production target | Existing role grants AND website assignment AND action permission | Role matrix test |
| Session leakage | Shared parent-domain cookie exposed to sibling subdomain | Canonical Admin host; host-only Secure/HttpOnly/SameSite cookie | Cookie/header inspection |
| Credential disclosure | DB/FTP secret stored in registry or logs | Secret references only; private config/Actions environments; redacted logs | Secret scanning and log tests |
| Path traversal | Admin submits `../../` document root | Server-side path allowlist; no arbitrary filesystem path | Path fuzz/negative tests |
| Unsafe deployment | Development workflow uploads into Primary root | Separate environments/credentials/target assertions; no wildcard target | Workflow contract and post-deploy domain checks |
| Destructive provisioning | Wrong DB dropped/reinitialized | Explicit target confirmation, backup and restore proof, no destructive auto-provision | Migration dry-run and approval record |
| Audit tampering | Tenant action omitted from chain | Central audit context, hash-chain compatibility, append-only event policy | Chain integrity test |
| Media leakage | Tenant accesses another tenant's uploads/evidence | Separate storage namespace and access checks; private evidence outside web root | Direct URL and authorization tests |
| DNS/SSL misbinding | Domain resolves to wrong root | DNS and certificate verification before activation | External host/SSL checks |

## 2. Security invariants

- A request resolves to exactly one active website.
- No unresolved or unverified hostname falls back to Primary.
- Central authentication does not imply access to every tenant.
- A non-super-admin needs an active website assignment.
- Each data operation uses the already-authorized tenant connection.
- No request can supply a database DSN, secret, document-root path or FTP target.
- Production and Development data, media and deployments remain separate.
- Tenant selection and deployment actions are audited.
- All migrations are additive, reversible where practical and tested against a restored copy.
- Admin routes remain noindex/no-store and protected by current authentication/CSRF controls.

## 3. Migration and rollback plan

### Pre-migration gates

1. Confirm the exact live Production database and current schema version read-only.
2. Obtain a real database and files backup.
3. Verify checksum and a successful isolated restore.
4. Confirm the backup includes uploads, private evidence, configuration references and deployment state as applicable.
5. Create a migration preview with table/column/index/FK changes.
6. Run migration against an isolated copy first.
7. Record the current Git SHA and deployment target.
8. Obtain explicit Production migration approval separately.

### Additive migration sequence (future phase)

- M1: create `websites`, `website_domains`, `website_admin_access`, `website_deployments` and non-secret DB profile metadata.
- M2: add nullable tenant context to central audit records or create a dedicated tenant audit event table; validate the existing hash-chain payload.
- M3: add indexes/constraints and seed a Primary registry record only after domain verification.
- M4: seed onik as `pending_setup`; activate only after DNS, SSL, root, DB and smoke checks.
- M5: no content data copy until source/target mapping and data ownership are approved.

Do not alter existing role ENUM values, account status, password hashes, production content, finance records or community data as part of these migrations.

### Rollback

- Registry tables: disable the tenant/domain first; retain audit evidence. Drop newly created tables only if no records depend on them and explicit approval is given.
- Additive nullable audit context: application rollback must continue to write legacy audit rows; do not remove hash-chain tables.
- Tenant DB: disable its domain and preserve the database/files for investigation; do not delete automatically.
- Deployment: restore the last verified release artifact/commit to that website's own root. Never restore Development files into Production or vice versa.
- If a migration is not safely reversible, use a forward-fix plan and restored backup rather than improvised destructive rollback.

## 4. Implementation roadmap

### Phase 1A — architecture sign-off
- Confirm central-control-plane plus database-per-tenant topology.
- Approve ERD and table data dictionary.
- Resolve central actor references/FK compatibility.
- Confirm per-website access model and canonical Admin URL.
- Confirm hosting/database limits and actual root mappings.

### Phase 1B — registry foundation
- Add additive registry migration in a feature branch.
- Build migration contract and isolated MySQL apply/replay tests.
- Add read-only registry repository/service.
- Add website-domain resolver with fail-closed tests.
- Do not expose provisioning or deployment controls yet.

### Phase 2 — central Admin UI and access control
- Add Website Registry list/detail and Website Selector.
- Add explicit website access assignments.
- Enforce current role grants plus website assignment.
- Add audit context and security tests.
- Keep the existing Admin URL canonical.

### Phase 3 — tenant connection routing
- Add central and tenant PDO factories.
- Keep Primary mapped to the current database.
- Provision a separate onik database after hosting verification.
- Refactor modules in small groups: public settings/content, menus/homepage, media, then operational modules.
- Add cross-tenant negative tests for each group.

### Phase 4 — isolated deployment
- Keep current Primary workflow unchanged until target mapping is verified.
- Add onik-only workflow with separate GitHub Environment, FTPS credentials and destination.
- Verify exact target and domain before/after upload.
- Ensure upload exclusions preserve private config, storage, uploads, logs and evidence.
- Require manual approval for Production deployment.

### Phase 5 — onboarding automation
- Add New Website workflow with validation and a pending state.
- Integrate DNS/SSL/hosting provisioning only if a supported API exists and permissions are explicitly configured.
- Otherwise show a guided manual checklist and verify each external step before activation.
- Add per-site health, progress and deployment reporting.

## 5. Phase 1 acceptance checklist

- [ ] ERD reviewed.
- [ ] Schema reuse matrix reviewed.
- [ ] Primary/Development DB strategy approved.
- [ ] Existing Admin identity and RBAC reuse approved.
- [ ] Actor foreign-key compatibility decision approved.
- [ ] Hosting document roots independently verified.
- [ ] Additional database capacity confirmed.
- [ ] Deployment destination isolation proven.
- [ ] Threat model and rollback plan approved.
- [ ] No Production migration/deployment/permission change performed.

## 6. Current blockers

- HostNin server-side access is unavailable through the connected Termalin integration at this time.
- Actual DNS, SSL, FTP root and both absolute document-root mappings are not verified.
- Additional HostNin MySQL database/user capacity is unknown.
- Private `config/config.php` was not read; only the committed example was inspected.
- Existing tenant tables have foreign keys to `admin_users`; cross-database actor-reference design must be resolved before database-per-tenant migrations.
- The current deployment workflow targets only the Primary domain and relative FTP `./`.

Phase 1 remains a design deliverable until these inputs and the acceptance checklist are reviewed.
