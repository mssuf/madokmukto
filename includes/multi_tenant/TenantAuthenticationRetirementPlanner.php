<?php
declare(strict_types=1);

require_once __DIR__ . '/TenantDatabaseIdentityGuard.php';

/**
 * Read-only planner for retiring empty central authentication tables from an
 * already converted, non-Primary tenant DB. Returned DROP SQL is never run here.
 */
final class TenantAuthenticationRetirementPlanner
{
    public function build(PDO $tenantPdo, string $expectedWebsiteCode): array
    {
        TenantDatabaseIdentityGuard::assertTenant($tenantPdo, $expectedWebsiteCode);

        $remaining = (int) $tenantPdo->query(
            "SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_NAME = 'admin_users'"
        )->fetchColumn();
        if ($remaining !== 0) {
            throw new RuntimeException('Central Admin foreign keys remain; authentication retirement refused.');
        }

        $statements = array();
        foreach (array('admin_login_limits', 'admin_users') as $tableName) {
            $exists = $tenantPdo->prepare(
                'SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
            );
            $exists->execute(array('table_name' => $tableName));
            if ((int) $exists->fetchColumn() === 0) {
                continue;
            }

            $count = (int) $tenantPdo->query(
                'SELECT COUNT(*) FROM ' . $tableName
            )->fetchColumn();
            if ($count !== 0) {
                throw new RuntimeException('Central authentication table is not empty; manual review required.');
            }
            $statements[] = 'DROP TABLE ' . $tableName;
        }
        return $statements;
    }
}
