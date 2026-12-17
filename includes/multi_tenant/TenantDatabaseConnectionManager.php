<?php
declare(strict_types=1);

/**
 * Resolves private DB profiles only after a verified active website is selected.
 * Registry rows contain profile keys, never connection credentials.
 */
final class TenantDatabaseConnectionManager
{
    /** @var PDO */
    private $centralPdo;
    private $centralHost;
    private $centralDatabaseName;
    private $profiles;
    private $connector;
    private $connections = array();

    public function __construct(
        PDO $centralPdo,
        string $centralHost,
        string $centralDatabaseName,
        array $profiles,
        $connector = null
    ) {
        $this->centralPdo = $centralPdo;
        $this->centralHost = strtolower(trim($centralHost));
        $this->centralDatabaseName = $centralDatabaseName;
        $this->profiles = $profiles;
        $this->connector = $connector;

        if ($this->centralHost === '' || !preg_match('/^[A-Za-z0-9_.-]+$/D', $centralDatabaseName)) {
            throw new InvalidArgumentException('Central database identity is invalid.');
        }
        $profileEndpoints = array();
        foreach ($profiles as $key => $profile) {
            if (!is_string($key) || !preg_match('/^[A-Za-z0-9_.-]{1,100}$/D', $key)
                || !is_array($profile)) {
                throw new InvalidArgumentException('Tenant database profile map is invalid.');
            }
            foreach (array('host', 'name', 'user', 'password', 'charset', 'website_code') as $required) {
                if (!array_key_exists($required, $profile)) {
                    throw new InvalidArgumentException('Tenant database profile is incomplete.');
                }
            }
            if (!preg_match('/^[A-Za-z0-9_.-]+$/D', (string) $profile['website_code'])
                || !preg_match('/^[A-Za-z0-9_.-]+$/D', (string) $profile['host'])
                || !preg_match('/^[A-Za-z0-9_.-]+$/D', (string) $profile['name'])
                || !in_array($profile['charset'], array('utf8mb4', 'utf8'), true)) {
                throw new InvalidArgumentException('Tenant database profile contains an invalid endpoint.');
            }
            $endpointKey = strtolower((string) $profile['host']) . '|' . (string) $profile['name'];
            if (isset($profileEndpoints[$endpointKey])) {
                throw new InvalidArgumentException('Two tenant profile keys must not share one database endpoint.');
            }
            $profileEndpoints[$endpointKey] = $key;
        }
    }

    public function forWebsite(array $website): PDO
    {
        if (!isset($website['id'], $website['website_code'], $website['environment'],
                   $website['lifecycle_status'], $website['database_profile_key'])
            || (int) $website['id'] < 1
            || $website['lifecycle_status'] !== 'active') {
            throw new RuntimeException('Website is not eligible for tenant database access.');
        }

        $profileKey = (string) $website['database_profile_key'];
        if (!isset($this->profiles[$profileKey])) {
            throw new RuntimeException('Website database profile is not configured.');
        }

        $cacheKey = (int) $website['id'] . ':' . $profileKey;
        if (isset($this->connections[$cacheKey])) {
            return $this->connections[$cacheKey];
        }

        $profile = $this->profiles[$profileKey];
        if (strtolower((string) $profile['website_code']) !== strtolower((string) $website['website_code'])) {
            throw new RuntimeException('Database profile is not assigned to this website.');
        }
        $sameAsCentral = strtolower((string) $profile['host']) === $this->centralHost
            && (string) $profile['name'] === $this->centralDatabaseName;

        if (strtolower((string) $website['website_code']) === 'primary') {
            if (!$sameAsCentral || strtolower((string) $website['environment']) !== 'production') {
                throw new RuntimeException('Primary website must resolve to the existing central database.');
            }
            return $this->centralPdo;
        }

        if ($sameAsCentral) {
            throw new RuntimeException('Tenant database isolation violation: non-primary site points to central database.');
        }

        if (is_callable($this->connector)) {
            $pdo = call_user_func($this->connector, $profile);
        } else {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s',
                $profile['host'], $profile['name'], $profile['charset']);
            $pdo = new PDO($dsn, $profile['user'], $profile['password'], array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false
            ));
        }

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Tenant connector did not return a PDO connection.');
        }
        $this->connections[$cacheKey] = $pdo;
        return $pdo;
    }
}
