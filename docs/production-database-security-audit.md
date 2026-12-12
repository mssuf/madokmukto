# Production database security review (read-only checks)

This runbook is for the HostNin production database. It does not change database permissions, delete records, or apply migrations. Run the SQL in phpMyAdmin only after selecting the correct production database.

## 1. Confirm database version and selected schema

```sql
SELECT
    VERSION() AS database_version,
    DATABASE() AS selected_database,
    CURRENT_USER() AS connected_database_account;
```

Confirm that the selected database is the intended production database. Do not share account passwords or connection strings in chat.

## 2. Confirm critical tables use InnoDB

```sql
SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'audit_logs',
    'audit_log_chain',
    'audit_chain_state',
    'admin_users',
    'finance_transactions',
    'donation_payment_submissions',
    'household_support_cases',
    'community_support_records',
    'development_issues'
  )
ORDER BY TABLE_NAME;
```

All listed tables that exist and participate in transactions should report InnoDB. If a critical table is missing or uses a non-transactional engine, stop and investigate before changing data.

## 3. Review current database account grants

```sql
SHOW GRANTS FOR CURRENT_USER;
```

Review the result with the hosting provider or database administrator. The web application's database account should have only the privileges required by the application on its own database. Avoid granting global privileges, FILE, SUPER, PROCESS, CREATE USER, GRANT OPTION, or access to unrelated databases. Do not remove privileges blindly: the updater needs schema-change permissions when migrations are intentionally applied, while normal runtime access should be narrower if HostNin supports separate runtime and migration accounts.

## 4. Check audit-chain row counts and checkpoint

```sql
SELECT
    (SELECT COUNT(*) FROM audit_logs) AS audit_rows,
    (SELECT COUNT(*) FROM audit_log_chain) AS chained_rows;

SELECT id, last_audit_log_id, last_hash, updated_at
FROM audit_chain_state
WHERE id = 1;
```

These counts are a quick structural check only. They do not replace the full SHA-256 verification page at `/admin/audit-integrity.php`.

## 5. Check table sizes before maintenance

```sql
SELECT
    TABLE_NAME,
    TABLE_ROWS,
    DATA_LENGTH,
    INDEX_LENGTH,
    ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('audit_logs', 'audit_log_chain', 'audit_chain_state')
ORDER BY TABLE_NAME;
```

For InnoDB, TABLE_ROWS is an estimate. Use it for capacity awareness, not exact audit totals.

## 6. Backup and restore controls

- Keep encrypted, off-host backups of the database and application files.
- Include `audit_logs`, `audit_log_chain`, and `audit_chain_state` in every database backup.
- Keep server-only configuration and private evidence storage in the backup plan.
- Restore to an isolated staging environment first; never test restore by overwriting production.
- After restore, run the application health checks and the audit integrity page.
- Store periodic audit checkpoint pairs (latest audit ID and hash) outside the production database in a separately controlled append-only location.

## Limits of this review

Repository code cannot inspect HostNin's actual database grants, backup schedule, encryption settings, filesystem permissions, or restore history. The SQL above is a read-only checklist; no production database state has been independently inspected by this repository change.
