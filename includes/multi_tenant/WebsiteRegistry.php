<?php
declare(strict_types=1);

/**
 * Read-only access to the central Website Registry.
 * This class never provisions websites, writes registry rows or opens tenant DBs.
 */
final class WebsiteRegistry
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $centralPdo)
    {
        $this->pdo = $centralPdo;
    }

    public function findActiveWebsiteById(int $websiteId): ?array
    {
        if ($websiteId < 1) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT w.id, w.website_code, w.display_name, w.environment,
                    w.lifecycle_status, w.document_root_ref,
                    w.database_profile_key, w.deployment_environment
             FROM websites w
             WHERE w.id = :id AND w.lifecycle_status = 'active'
             LIMIT 1"
        );
        $stmt->execute(array('id' => $websiteId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function findActiveWebsiteByHost(string $hostname): ?array
    {
        $normalized = WebsiteDomainResolver::normalizeHost($hostname);
        if ($normalized === null) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT w.id, w.website_code, w.display_name, w.environment,
                    w.lifecycle_status, w.database_profile_key,
                    d.hostname, d.domain_role, d.ssl_status
             FROM website_domains d
             INNER JOIN websites w ON w.id = d.website_id
             WHERE d.hostname = :hostname
               AND d.verification_status = 'verified'
               AND d.ssl_status = 'active'
               AND w.lifecycle_status = 'active'
             LIMIT 2"
        );
        $stmt->execute(array('hostname' => $normalized));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return count($rows) === 1 ? $rows[0] : null;
    }

    public function findActiveAdminAccess(int $adminUserId, int $websiteId): ?array
    {
        if ($adminUserId < 1 || $websiteId < 1) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT id, website_id, admin_user_id, access_level
             FROM website_admin_access
             WHERE admin_user_id = :admin_id
               AND website_id = :website_id
               AND revoked_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(array('admin_id' => $adminUserId, 'website_id' => $websiteId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function listWebsites(): array
    {
        $stmt = $this->pdo->query(
            "SELECT id, website_code, display_name, environment, lifecycle_status
             FROM websites ORDER BY id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
