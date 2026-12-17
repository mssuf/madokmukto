<?php
declare(strict_types=1);

/**
 * Exact-host resolver. Callers must pass the web server's HTTP_HOST only.
 * Forwarded-host headers are deliberately not read here.
 */
final class WebsiteDomainResolver
{
    public static function normalizeHost(string $host): ?string
    {
        $host = strtolower(trim($host));
        if ($host === '' || strlen($host) > 260 || strpos($host, ',') !== false) {
            return null;
        }

        // Accept an ordinary host:port authority, but never an IPv6 literal.
        if (substr_count($host, ':') === 1) {
            $parts = explode(':', $host, 2);
            if ($parts[1] === '' || !ctype_digit($parts[1]) || (int) $parts[1] > 65535) {
                return null;
            }
            $host = $parts[0];
        } elseif (strpos($host, ':') !== false) {
            return null;
        }

        $host = rtrim($host, '.');
        if ($host === '' || strlen($host) > 253 || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        $labels = explode('.', $host);
        if (count($labels) < 2) {
            return null;
        }
        foreach ($labels as $label) {
            if ($label === '' || strlen($label) > 63
                || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/D', $label)) {
                return null;
            }
        }
        return $host;
    }

    public function resolve(PDO $centralPdo, string $serverHost): ?array
    {
        $host = self::normalizeHost($serverHost);
        if ($host === null) {
            return null;
        }

        $registry = new WebsiteRegistry($centralPdo);
        return $registry->findActiveWebsiteByHost($host);
    }
}
