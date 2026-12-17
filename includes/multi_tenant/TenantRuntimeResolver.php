<?php
declare(strict_types=1);

require_once __DIR__ . '/WebsiteRegistry.php';
require_once __DIR__ . '/WebsiteAccessPolicy.php';

/**
 * Host -> verified registry record -> private tenant PDO.
 * Caller must supply the web server's HTTP_HOST value, never a forwarded-host header.
 */
final class TenantRuntimeResolver
{
    private $centralPdo;
    private $domainResolver;
    private $connections;
    private $accessPolicy;

    public function __construct(
        PDO $centralPdo,
        WebsiteDomainResolver $domainResolver,
        TenantDatabaseConnectionManager $connections
    ) {
        $this->centralPdo = $centralPdo;
        $this->domainResolver = $domainResolver;
        $this->connections = $connections;
        $this->accessPolicy = new WebsiteAccessPolicy();
    }

    /** Resolve a public request against an active, verified exact hostname. */
    public function resolve(string $serverHost)
    {
        $website = $this->domainResolver->resolve($this->centralPdo, $serverHost);
        if (!is_array($website)) {
            return null;
        }

        $tenantPdo = $this->connections->forWebsite($website);
        return array(
            'website' => $website,
            'pdo' => $tenantPdo
        );
    }

    /**
     * Admin path: verify central RBAC result and website assignment before
     * opening the tenant PDO. Public requests should use resolve().
     */
    public function resolveAdmin(
        string $serverHost,
        int $adminUserId,
        string $role,
        string $action,
        bool $existingRolePermission
    ) {
        if ($adminUserId < 1) {
            return null;
        }
        $website = $this->domainResolver->resolve($this->centralPdo, $serverHost);
        if (!is_array($website)) {
            return null;
        }

        $registry = new WebsiteRegistry($this->centralPdo);
        $assignment = $registry->findActiveAdminAccess($adminUserId, (int) $website['id']);
        $hasAssignment = is_array($assignment);
        $accessLevel = $hasAssignment
            ? (string) $assignment['access_level']
            : (strtolower(trim($role)) === 'super_admin' ? 'manage' : 'view');

        if (!$this->accessPolicy->allowsAction(
            $role,
            $hasAssignment,
            $accessLevel,
            $action,
            $existingRolePermission
        )) {
            return null;
        }

        // Connection selection occurs only after central authorization succeeds.
        $tenantPdo = $this->connections->forWebsite($website);
        return array(
            'website' => $website,
            'access' => $assignment,
            'pdo' => $tenantPdo
        );
    }
}
