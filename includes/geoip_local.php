<?php
declare(strict_types=1);

/**
 * Local-only Bangladesh GeoIP reader for the compact DB-IP Lite subset.
 * The source IP is read from the direct socket peer, used in memory, and never returned or stored.
 * Binary format: 16-byte header, sorted fixed-size IP ranges, then UTF-8 JSON labels.
 */
function madokmukto_geoip_database_path(): string
{
    return dirname(__DIR__) . '/storage/geoip/dbip-bangladesh.bin';
}

function madokmukto_geoip_database_version(string $path = ''): string
{
    if ($path === '') $path = madokmukto_geoip_database_path();
    $versionPath = dirname($path) . '/dbip-bangladesh.version';
    if (!is_file($versionPath) || !is_readable($versionPath)) return '';
    $version = trim((string) @file_get_contents($versionPath));
    return preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/', $version) ? $version : '';
}

function madokmukto_geoip_database_ready(string $path = ''): bool
{
    if ($path === '') $path = madokmukto_geoip_database_path();
    return is_file($path) && is_readable($path) && filesize($path) >= 16
        && madokmukto_geoip_database_version($path) !== '';
}

/**
 * Returns only approximate Bangladesh region/city labels; never returns the queried IP.
 * The optional path parameter exists for deterministic isolated tests.
 */
function madokmukto_geoip_lookup(string $ip, string $path = ''): ?array
{
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) return null;
    $packedIp = @inet_pton($ip);
    if ($packedIp === false) return null;
    if (strlen($packedIp) === 4) $packedIp = str_repeat("\0", 10) . "\xff\xff" . $packedIp;
    if (strlen($packedIp) !== 16) return null;
    if ($path === '') $path = madokmukto_geoip_database_path();
    if (!madokmukto_geoip_database_ready($path)) return null;

    $handle = @fopen($path, 'rb');
    if (!$handle) return null;
    try {
        $header = fread($handle, 16);
        if (!is_string($header) || strlen($header) !== 16) return null;
        $meta = unpack('a8magic/Ncount/Nrecords_end', $header);
        if (!is_array($meta) || $meta['magic'] !== 'MFBDGEO1'
            || $meta['count'] < 1 || $meta['count'] > 1000000
            || $meta['records_end'] !== 16 + ($meta['count'] * 40)
            || $meta['records_end'] > filesize($path)) return null;

        $low = 0;
        $high = (int) $meta['count'] - 1;
        while ($low <= $high) {
            $middle = (int) floor(($low + $high) / 2);
            $recordOffset = 16 + ($middle * 40);
            if (fseek($handle, $recordOffset) !== 0) return null;
            $recordBytes = fread($handle, 40);
            if (!is_string($recordBytes) || strlen($recordBytes) !== 40) return null;
            $record = unpack('a16start/a16end/Npayload_offset/Npayload_length', $recordBytes);
            if (!is_array($record)) return null;

            if (strcmp($packedIp, $record['start']) < 0) {
                $high = $middle - 1;
                continue;
            }
            if (strcmp($packedIp, $record['end']) > 0) {
                $low = $middle + 1;
                continue;
            }

            $payloadOffset = (int) $record['payload_offset'];
            $payloadLength = (int) $record['payload_length'];
            $fileSize = (int) filesize($path);
            if ($payloadOffset < (int) $meta['records_end'] || $payloadLength < 2
                || $payloadLength > 2048 || $payloadOffset + $payloadLength > $fileSize
                || fseek($handle, $payloadOffset) !== 0) return null;
            $payload = fread($handle, $payloadLength);
            if (!is_string($payload) || strlen($payload) !== $payloadLength) return null;
            $labels = json_decode($payload, true);
            if (!is_array($labels)) return null;
            $region = trim((string) ($labels['region'] ?? ''));
            $city = trim((string) ($labels['city'] ?? ''));
            if ($region === '' && $city === '') return null;
            return [
                'country_code' => 'BD',
                'region_name' => substr($region, 0, 120),
                'city_name' => substr($city, 0, 120),
                'geo_source' => 'dbip-lite',
                'database_version' => madokmukto_geoip_database_version($path),
            ];
        }
    } catch (Throwable $exception) {
        return null;
    } finally {
        fclose($handle);
    }
    return null;
}
