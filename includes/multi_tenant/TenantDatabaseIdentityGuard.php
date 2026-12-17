<?php
declare(strict_types=1);

/**
 * Fail-closed guard for tenant-only schema operations.
 * A tenant must carry an explicit non-Primary identity marker before any plan/sync.
 */
final class TenantDatabaseIdentityGuard
{
    public static function assertTenant(PDO $pdo, string $expectedWebsiteCode): void
    {
        $expectedWebsiteCode = strtolower(trim($expectedWebsiteCode));
        if ($expectedWebsiteCode === '' || $expectedWebsiteCode === 'primary'
            || !preg_match('/^[a-z0-9][a-z0-9_.-]{0,63}$/D', $expectedWebsiteCode)) {
            throw new RuntimeException('A non-Primary expected website code is required.');
        }

        $markerTable = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tenant_database_identity'"
        );
        $markerTable->execute();
        if ((int) $markerTable->fetchColumn() !== 1) {
            throw new RuntimeException('Tenant identity marker is missing; refusing tenant-only operation.');
        }

        // The central Website Registry must never be present in a tenant content database.
        $registryTable = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN ('websites','website_domains','website_admin_access',
                                  'website_database_profiles','website_deployments')"
        );
        $registryTable->execute();
        if ((int) $registryTable->fetchColumn() > 0) {
            throw new RuntimeException('Central Website Registry detected; tenant-only operation refused.');
        }

        $identity = $pdo->query(
            "SELECT website_code, is_primary FROM tenant_database_identity
             WHERE singleton_id = 1 LIMIT 2"
        )->fetchAll(PDO::FETCH_ASSOC);

        if (count($identity) !== 1
            || strtolower((string) $identity[0]['website_code']) !== $expectedWebsiteCode
            || (int) $identity[0]['is_primary'] !== 0) {
            throw new RuntimeException('Tenant database identity does not match the expected website.');
        }
    }
}
