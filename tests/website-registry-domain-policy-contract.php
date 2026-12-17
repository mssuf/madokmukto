<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/multi_tenant/WebsiteDomainResolver.php';
require dirname(__DIR__) . '/includes/multi_tenant/WebsiteAccessPolicy.php';

$valid = array(
    'MadokmuktoFoundation.com' => 'madokmuktofoundation.com',
    'onik.madokmuktofoundation.com:443' => 'onik.madokmuktofoundation.com',
    'example.org.' => 'example.org',
    'madokmuktofoundation.com.evil.test' => 'madokmuktofoundation.com.evil.test'
);
foreach ($valid as $input => $expected) {
    if (WebsiteDomainResolver::normalizeHost($input) !== $expected) {
        fwrite(STDERR, 'FAIL: valid host normalization: ' . $input . PHP_EOL);
        exit(1);
    }
}

$invalid = array(
    '',
    'localhost',
    '127.0.0.1',
    'madokmuktofoundation.com,evil.test',
    'https://madokmuktofoundation.com',
    'onik..madokmuktofoundation.com',
    '-bad.example.org',
    'bad-.example.org',
    'example.org:99999',
    'example.org/path'
);
foreach ($invalid as $input) {
    if (WebsiteDomainResolver::normalizeHost($input) !== null) {
        fwrite(STDERR, 'FAIL: invalid host accepted: ' . $input . PHP_EOL);
        exit(1);
    }
}

$policy = new WebsiteAccessPolicy();
$cases = array(
    array('editor', false, 'manage', 'view', true, false),
    array('editor', true, 'view', 'operate', true, false),
    array('editor', true, 'operate', 'operate', true, true),
    array('editor', true, 'manage', 'manage', false, false),
    array('super_admin', false, 'manage', 'manage', true, true),
    array('super_admin', false, 'manage', 'manage', false, false),
    array('admin', false, 'operate', 'view', true, false),
    array('admin', true, 'unknown', 'view', true, false)
);
foreach ($cases as $case) {
    $actual = $policy->allowsAction($case[0], $case[1], $case[2], $case[3], $case[4]);
    if ($actual !== $case[5]) {
        fwrite(STDERR, 'FAIL: website permission policy case for role ' . $case[0] . PHP_EOL);
        exit(1);
    }
}

$registrySource = file_get_contents(dirname(__DIR__) . '/includes/multi_tenant/WebsiteRegistry.php');
if (strpos($registrySource, 'd.hostname = :hostname') === false || stripos($registrySource, 'LIKE') !== false) {
    fwrite(STDERR, 'FAIL: tenant domain lookup must use exact hostname equality' . PHP_EOL);
    exit(1);
}

echo "PASS: exact hostname lookup prevents suffix-based tenant spoofing" . PHP_EOL;
echo "PASS: host normalization rejects malformed authorities and IP literals" . PHP_EOL;
echo "PASS: website access policy is deny-by-default and never overrides existing RBAC" . PHP_EOL;
