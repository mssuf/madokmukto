<?php
declare(strict_types=1);

/**
 * Return an external source URL only when it is an absolute HTTP(S) URL.
 * This prevents stored source metadata from becoming a javascript: or other
 * active-content link in the Admin preview.
 */
function locality_import_safe_source_url(string $value): ?string
{
    $url = trim($value);
    if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) {
        return null;
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }

    $parts = parse_url($url);
    if (!is_array($parts)
        || !isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
        || isset($parts['user'])
        || isset($parts['pass'])) {
        return null;
    }

    return $url;
}
