<?php
declare(strict_types=1);

require_once __DIR__ . '/TenantDatabaseIdentityGuard.php';

/**
 * Copies only central Admin identity attribution fields into one tenant DB.
 * This service is not an authentication or authorization provider.
 */
final class TenantAdminActorSynchronizer
{
    public function syncOne(PDO $centralPdo, PDO $tenantPdo, int $adminUserId, string $expectedWebsiteCode): bool
    {
        TenantDatabaseIdentityGuard::assertTenant($tenantPdo, $expectedWebsiteCode);
        if ($adminUserId < 1) {
            throw new InvalidArgumentException('A positive central Admin ID is required.');
        }

        $central = $centralPdo->prepare(
            'SELECT id, name, status FROM admin_users WHERE id = :id LIMIT 1'
        );
        $central->execute(array('id' => $adminUserId));
        $actor = $central->fetch(PDO::FETCH_ASSOC);

        if (!is_array($actor)) {
            $deactivate = $tenantPdo->prepare(
                "UPDATE tenant_admin_actors
                 SET status = 'inactive', synced_at = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $deactivate->execute(array('id' => $adminUserId));
            return false;
        }

        $status = $actor['status'] === 'active' ? 'active' : 'inactive';
        $displayName = trim((string) $actor['name']);
        if ($displayName === '') {
            $displayName = 'Unavailable Admin';
        }

        $upsert = $tenantPdo->prepare(
            "INSERT INTO tenant_admin_actors (id, display_name, status, synced_at)
             VALUES (:id, :display_name, :status, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                status = VALUES(status),
                synced_at = CURRENT_TIMESTAMP"
        );
        $upsert->execute(array(
            'id' => (int) $actor['id'],
            'display_name' => $displayName,
            'status' => $status
        ));
        return true;
    }
}
