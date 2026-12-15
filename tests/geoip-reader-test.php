<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/geoip_local.php';

$directory = sys_get_temp_dir() . '/madokmukto-geoip-' . bin2hex(random_bytes(5));
if (!mkdir($directory, 0700, true)) throw new RuntimeException('Cannot create GeoIP test directory.');
$path = $directory . '/dbip-bangladesh.bin';
$versionPath = $directory . '/dbip-bangladesh.version';
$start = str_repeat("\0", 10) . "\xff\xff" . inet_pton('1.1.1.0');
$end = str_repeat("\0", 10) . "\xff\xff" . inet_pton('1.1.1.255');
$payload = json_encode(['region' => 'Dhaka', 'city' => 'Dhaka'], JSON_UNESCAPED_UNICODE);
$recordsEnd = 16 + 40;
$header = pack('a8NN', 'MFBDGEO1', 1, $recordsEnd);
$record = pack('a16a16NN', $start, $end, $recordsEnd, strlen($payload));
file_put_contents($path, $header . $record . $payload);
file_put_contents($versionPath, "2026-12\n");

try {
    $found = madokmukto_geoip_lookup('1.1.1.10', $path);
    if (!is_array($found) || $found['region_name'] !== 'Dhaka' || $found['city_name'] !== 'Dhaka') {
        throw new RuntimeException('IPv4 location lookup failed.');
    }
    if (madokmukto_geoip_lookup('8.8.8.8', $path) !== null) {
        throw new RuntimeException('Unknown IP must not be assigned a location.');
    }
    if (madokmukto_geoip_lookup('127.0.0.1', $path) !== null) {
        throw new RuntimeException('Private IP must not be geolocated.');
    }
    if (isset($found['ip']) || isset($found['ip_address'])) {
        throw new RuntimeException('Lookup must never return an IP address.');
    }
    echo "PASS: local GeoIP IPv4 lookup, unknown/private filtering and IP minimization\n";
} finally {
    @unlink($path);
    @unlink($versionPath);
    @rmdir($directory);
}
