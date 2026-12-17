<?php
declare(strict_types=1);

/**
 * Host -> verified registry record -> private tenant PDO.
 * Caller must supply the server's HTTP_HOST value, never a forwarded-host header.
 */
final class TenantRuntimeResolver
{
    private $centralPdo;
    private $domainResolver;
    private $connections;

    public function __construct(
        PDO $centralPdo,
        WebsiteDomainResolver $domainResolver,
        TenantDatabaseConnectionManager $connections
    ) {
        $this->centralPdo = $centralPdo;
        $this->domainResolver = $domainResolver;
        $this->connections = $connections;
    }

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
}
