<?php
declare(strict_types=1);

require_once __DIR__ . '/TenantDatabaseIdentityGuard.php';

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
                    k.REFERENCED_COLUMN_NAME, c.COLUMN_TYPE,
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

        $targetQuery = $tenantPdo->query(
            "SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME,
                    k.REFERENCED_COLUMN_NAME, r.DELETE_RULE, r.UPDATE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
              AND r.TABLE_NAME = k.TABLE_NAME
              AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.CONSTRAINT_SCHEMA = DATABASE()
               AND k.REFERENCED_TABLE_NAME = 'tenant_admin_actors'
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION"
        );
        $targetRows = $targetQuery->fetchAll(PDO::FETCH_ASSOC);
        $targetByColumn = array();
        foreach ($targetRows as $target) {
            if (strtolower($target['REFERENCED_COLUMN_NAME']) !== 'id') {
                continue;
            }
            $key = $target['TABLE_NAME'] . '.' . $target['COLUMN_NAME'];
            if (isset($targetByColumn[$key])) {
                throw new RuntimeException('Multiple tenant actor FKs on one actor column require manual review.');
            }
            $targetByColumn[$key] = $target;
        }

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
                || preg_replace('/\(\d+\)/', '', strtoupper($row['COLUMN_TYPE'])) !== 'BIGINT UNSIGNED') {
                throw new RuntimeException('Actor FK column type/reference does not match tenant actor key.');
            }

            $table = $this->identifier($row['TABLE_NAME']);
            $column = $this->identifier($row['COLUMN_NAME']);
            $oldConstraint = $this->identifier($row['CONSTRAINT_NAME']);
            $deleteRule = $this->rule($row['DELETE_RULE']);
            $updateRule = $this->rule($row['UPDATE_RULE']);
            $columnKey = $row['TABLE_NAME'] . '.' . $row['COLUMN_NAME'];

            if (isset($targetByColumn[$columnKey])) {
                $existingTarget = $targetByColumn[$columnKey];
                if ($this->rule($existingTarget['DELETE_RULE']) !== $deleteRule
                    || $this->rule($existingTarget['UPDATE_RULE']) !== $updateRule) {
                    throw new RuntimeException('Partially converted actor FK has mismatched delete/update rules.');
                }
                // Interrupted after target FK creation: finish by removing the old edge only.
                $sql[] = "ALTER TABLE {$table} DROP FOREIGN KEY {$oldConstraint}";
                continue;
            }

            $sql[] = "INSERT IGNORE INTO tenant_admin_actors (id, display_name, status)
                      SELECT DISTINCT {$column},
                             CONCAT('Former Admin #', {$column}), 'inactive'
                      FROM {$table} WHERE {$column} IS NOT NULL";

            $newName = 'fk_tenant_actor_' . substr(
                hash('sha256', $row['TABLE_NAME'] . '.' . $row['CONSTRAINT_NAME'] . '.' . $row['COLUMN_NAME']),
                0,
                40
            );
            $newConstraint = $this->identifier($newName);
            $sql[] = "ALTER TABLE {$table}
                      ADD CONSTRAINT {$newConstraint}
                      FOREIGN KEY ({$column}) REFERENCES tenant_admin_actors (id)
                      ON DELETE {$deleteRule} ON UPDATE {$updateRule}";
            $sql[] = "ALTER TABLE {$table} DROP FOREIGN KEY {$oldConstraint}";
        }

        return $sql;
    }
}
