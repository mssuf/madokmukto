<?php
declare(strict_types=1);

require_once __DIR__ . '/TenantDatabaseIdentityGuard.php';

/**
 * Read-only metadata planner for tenant-only actor FK conversion.
 * build() returns SQL strings; it never executes the returned statements.
 */
final class TenantActorMigrationPlanner
{
    private function identifier(string $value): string
    {
        if (!preg_match('/^[A-Za-z0-9_$]+$/D', $value)) {
            throw new RuntimeException('Unsafe SQL identifier in schema metadata.');
        }
        return '`' . $value . '`';
    }

    private function rule(string $value): string
    {
        $value = strtoupper($value);
        $allowed = array('RESTRICT', 'CASCADE', 'SET NULL', 'NO ACTION');
        if (!in_array($value, $allowed, true)) {
            throw new RuntimeException('Unsupported foreign-key action in schema metadata.');
        }
        return $value;
    }

    public function build(PDO $tenantPdo, string $expectedWebsiteCode): array
    {
        TenantDatabaseIdentityGuard::assertTenant($tenantPdo, $expectedWebsiteCode);
        $sql = array(
            "CREATE TABLE IF NOT EXISTS tenant_admin_actors (
                id BIGINT UNSIGNED NOT NULL,
                display_name VARCHAR(150) NOT NULL DEFAULT 'Unavailable Admin',
                status ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
                synced_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_tenant_admin_actors_status (status)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $query = $tenantPdo->query(
            "SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME,
                    k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME,
                    c.COLUMN_TYPE, c.IS_NULLABLE,
                    r.DELETE_RULE, r.UPDATE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              AND r.TABLE_NAME = k.TABLE_NAME
              AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             INNER JOIN information_schema.COLUMNS c
               ON c.TABLE_SCHEMA = k.TABLE_SCHEMA
              AND c.TABLE_NAME = k.TABLE_NAME
              AND c.COLUMN_NAME = k.COLUMN_NAME
             WHERE k.CONSTRAINT_SCHEMA = DATABASE()
               AND k.REFERENCED_TABLE_NAME = 'admin_users'
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION"
        );

        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        $groups = array();
        foreach ($rows as $row) {
            $key = $row['TABLE_NAME'] . '.' . $row['CONSTRAINT_NAME'];
            if (!isset($groups[$key])) {
                $groups[$key] = array();
            }
            $groups[$key][] = $row;
        }

        foreach ($groups as $group) {
            if (count($group) !== 1) {
                throw new RuntimeException('Composite Admin actor foreign keys require manual review.');
            }
            $row = $group[0];
            if (strtolower($row['REFERENCED_COLUMN_NAME']) !== 'id'
                || preg_replace('/\\(\\d+\\)/', '', strtoupper($row['COLUMN_TYPE'])) !== 'BIGINT UNSIGNED') {
                throw new RuntimeException('Actor FK column type/reference does not match tenant actor key.');
            }

            $table = $this->identifier($row['TABLE_NAME']);
            $column = $this->identifier($row['COLUMN_NAME']);
            $constraint = $this->identifier($row['CONSTRAINT_NAME']);
            $deleteRule = $this->rule($row['DELETE_RULE']);
            $updateRule = $this->rule($row['UPDATE_RULE']);

            // Preserve historical attribution before replacing the FK target.
            $sql[] = "INSERT IGNORE INTO tenant_admin_actors (id, display_name, status)
                      SELECT DISTINCT {$column},
                             CONCAT('Former Admin #', {$column}), 'inactive'
                      FROM {$table} WHERE {$column} IS NOT NULL";

            $sql[] = "ALTER TABLE {$table}
                      DROP FOREIGN KEY {$constraint},
                      ADD CONSTRAINT {$constraint}
                      FOREIGN KEY ({$column}) REFERENCES tenant_admin_actors (id)
                      ON DELETE {$deleteRule} ON UPDATE {$updateRule}";
        }

        return $sql;
    }
}
