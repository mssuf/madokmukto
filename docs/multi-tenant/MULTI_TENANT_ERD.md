# Multi-Tenant Website Registry — ERD and Data Dictionary

**Status:** Proposed logical design only; no SQL migration has been applied.  
**Baseline:** `bf7ab215058b40908d2b0bef0688f8ec47e81f41`

## 1. Control-plane ERD

```mermaid
erDiagram
    ADMIN_USERS ||--o{ WEBSITE_ADMIN_ACCESS : assigned
    WEBSITES ||--o{ WEBSITE_ADMIN_ACCESS : grants
    WEBSITES ||--|{ WEBSITE_DOMAINS : owns
    WEBSITES ||--o{ WEBSITE_DEPLOYMENTS : receives
    WEBSITES ||--o{ WEBSITE_AUDIT_EVENTS : records
    WEBSITES ||--o{ WEBSITE_DATABASE_PROFILES : references

    ADMIN_USERS {
        bigint id PK
        varchar email UK
        varchar role
        varchar status
    }
    WEBSITES {
        bigint id PK
        varchar website_code UK
        varchar display_name
        varchar environment
        varchar lifecycle_status
        varchar database_profile_key
        varchar deployment_environment
        datetime created_at
    }
    WEBSITE_DOMAINS {
        bigint id PK
        bigint website_id FK
        varchar hostname UK
        varchar domain_role
        varchar verification_status
        varchar ssl_status
        boolean is_primary
    }
    WEBSITE_ADMIN_ACCESS {
        bigint id PK
        bigint website_id FK
        bigint admin_user_id FK
        varchar access_level
        bigint granted_by
        datetime granted_at
    }
    WEBSITE_DEPLOYMENTS {
        bigint id PK
        bigint website_id FK
        varchar git_ref
        char commit_sha
        varchar deployment_status
        varchar target_key
        json verification_summary
        datetime started_at
        datetime finished_at
    }
    WEBSITE_AUDIT_EVENTS {
        bigint id PK
        bigint website_id FK
        bigint admin_user_id FK
        varchar action
        varchar entity_type
        bigint entity_id
        varchar outcome
        datetime created_at
    }
    WEBSITE_DATABASE_PROFILES {
        bigint id PK
        bigint website_id FK
        varchar profile_key UK
        varchar driver
        varchar status
        datetime verified_at
    }
```

The existing `admin_users` table is reused as the central identity table. The proposed tables above are design entities, not existing production tables.

## 2. Proposed data dictionary

### websites

| Field | Proposed type | Rule |
|---|---|---|
| id | BIGINT UNSIGNED | Primary key |
| website_code | VARCHAR(64) | Unique immutable slug, e.g. `primary`, `onik` |
| display_name | VARCHAR(180) | Required |
| environment | ENUM | production, development, staging |
| lifecycle_status | ENUM | pending_setup, provisioning, active, suspended, archived |
| document_root_ref | VARCHAR(120) | Server-side allowlisted reference, not arbitrary input |
| database_profile_key | VARCHAR(100) | Secret-free profile identifier |
| deployment_environment | VARCHAR(100) | GitHub Environment key |
| created_by | BIGINT UNSIGNED | References central admin |
| created_at / updated_at | DATETIME | Audit timestamps |

Do not store DB passwords, FTP passwords, private keys or API tokens in this table.

### website_domains

| Field | Proposed type | Rule |
|---|---|---|
| id | BIGINT UNSIGNED | Primary key |
| website_id | BIGINT UNSIGNED | FK to websites |
| hostname | VARCHAR(253) | Unique normalized hostname |
| domain_role | ENUM | primary, subdomain, alias |
| is_primary | TINYINT(1) | At most one primary domain per website |
| verification_status | ENUM | pending, verified, failed |
| ssl_status | ENUM | unknown, pending, active, invalid |
| verified_at | DATETIME | Set only after external verification |

Use exact host matching. Never use suffix-only or wildcard matching for tenant authorization.

### website_admin_access

| Field | Proposed type | Rule |
|---|---|---|
| id | BIGINT UNSIGNED | Primary key |
| website_id | BIGINT UNSIGNED | FK |
| admin_user_id | BIGINT UNSIGNED | FK |
| access_level | ENUM | view, operate, manage |
| granted_by | BIGINT UNSIGNED | Central admin actor |
| granted_at | DATETIME | Audit timestamp |
| revoked_at | DATETIME NULL | Revocation marker |

Unique active assignment per website/admin. `super_admin` remains globally privileged under the existing role policy; other roles require an explicit assignment.

### website_deployments

Store immutable attempt records: website, source branch/ref, full commit SHA, workflow run identifier, target key, actor, status, start/end time and sanitized verification summary. Never store secrets or raw environment dumps.

### website_database_profiles

Store only a profile key and non-secret metadata. The key must map to a private deployment configuration entry. A profile row must not contain a password, raw DSN, arbitrary path or user-editable connection string.

### website_audit_events

Can be implemented as a dedicated table or by adding a nullable `website_id` to the existing central `audit_logs` table. Prefer extending the existing audit chain only after designing how website context is included in the canonical hash payload; do not bypass the existing hash-chain integrity code.

## 3. Tenant database ERD

Each website database reuses the current application schema for its own content and operational records. Examples:

```mermaid
erDiagram
    SITE_SETTINGS {
        varchar setting_key PK
        text setting_value
    }
    PAGES {
        bigint id PK
        varchar slug
        varchar status
    }
    NEWS_POSTS {
        bigint id PK
        varchar slug
        varchar status
    }
    ACTIVITIES {
        bigint id PK
        date event_date
    }
    NOTICES {
        bigint id PK
        varchar status
    }
    SITE_MENU_ITEMS {
        bigint id PK
        varchar menu_location
    }
    HOMEPAGE_REVISIONS {
        bigint id PK
        int revision_no
        varchar status
    }
    HOMEPAGE_PUBLICATION {
        tinyint id PK
        bigint revision_id FK
    }
    MEDIA_GALLERY {
        bigint id PK
        varchar file_path
        varchar status
    }
    COMMUNITY_LOCALITIES {
        bigint id PK
        varchar locality_type
        varchar code
    }
    MEMBERS {
        bigint id PK
        varchar member_code
        varchar status
    }
    VOLUNTEERS {
        bigint id PK
        varchar status
    }
    DONATIONS {
        bigint id PK
        varchar receipt_no
        decimal amount
    }
    FINANCE_TRANSACTIONS {
        bigint id PK
        decimal amount
        date transaction_date
    }
    VISITOR_EVENTS {
        bigint id PK
        datetime created_at
    }
    HOMEPAGE_REVISIONS ||--o| HOMEPAGE_PUBLICATION : published_by_pointer
```

These entities are intentionally shown without cross-tenant foreign keys: each tenant database is isolated. Existing foreign keys to `admin_users` require a staged compatibility design because Admin identities remain central. Options are (a) retain stable central actor IDs without cross-database FKs, with actor identity resolved centrally, or (b) create a tenant-local actor-reference table. Do not silently remove or weaken existing constraints; map each FK before implementation.

## 4. Database-per-tenant vs shared-schema alternative

**Recommended:** separate content database per website, because it gives a strong boundary and lets current modules reuse their existing table names and queries after connection routing.

**Alternative:** one shared database with `website_id` on every tenant-owned table and every relevant unique key, index, child table and join. This is not a partial change: every read, write, export, background job, analytics query and foreign-key relationship must enforce the tenant key. Missing one filter creates cross-tenant data exposure. Do not mix the two strategies opportunistically.

## 5. Initial logical records

| website_code | Domain | Environment | Document Root (user-provided) | Database |
|---|---|---|---|---|
| primary | madokmuktofoundation.com | production | `/home/sites/14a/3/3f2bbf175b/madokmukto` | Existing configured DB |
| onik | onik.madokmuktofoundation.com | development | `/home/sites/14a/3/3f2bbf175b/onik` | New isolated DB required |

Document roots are user-provided values, not hosting-verified facts. The onik database has not been provisioned or verified.

## 6. Migration sequencing

1. Create a verified backup and isolated restore evidence before any schema change.
2. Add registry tables in the control-plane database using an additive, idempotent migration.
3. Seed only the Primary and onik registry metadata after domain/root ownership is verified.
4. Add website context to central audit events with a backward-compatible nullable field or dedicated table.
5. Add website access assignments without modifying existing role enum/grants.
6. Configure a separate onik content database and apply the existing schema/migrations in an isolated environment.
7. Validate old Primary routes and Admin login against the unchanged Primary database.
8. Only then begin tenant-aware connection routing in application code.

No SQL from this proposal is approved for Production execution.
