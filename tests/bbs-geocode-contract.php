<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bbs-geocode.php';

$cases = [
    ['division keeps leading zero', '01', 'division', true, '01'],
    ['district code', '3026', 'district', true, '3026'],
    ['upazila code', '302618', 'upazila', true, '302618'],
    ['thana code', '302618', 'thana', true, '302618'],
    ['city corporation code', '302618', 'city_corporation', true, '302618'],
    ['union code', '30261813', 'union', true, '30261813'],
    ['ward code', '30261801', 'ward', true, '30261801'],
    ['mauza code', '30261851419', 'mouza', true, '30261851419'],
    ['formatted code', '30-26-18-51-419', 'mouza', true, '30261851419'],
    ['wrong union length', '3026181', 'union', false, ''],
    ['non-numeric rejected', '30A61813', 'union', false, ''],
    ['village remains source-specific', '30261813', 'village', true, '30261813'],
];
foreach ($cases as $case) {
    $result = madokmukto_validate_bbs_geocode($case[1], $case[2]);
    if ($result['valid'] !== $case[3]) {
        fwrite(STDERR, 'FAIL: ' . $case[0] . PHP_EOL);
        exit(1);
    }
    if ($case[4] !== '' && ($result['segments']['normalized'] ?? '') !== $case[4]) {
        fwrite(STDERR, 'FAIL: normalization/leading-zero case ' . $case[0] . PHP_EOL);
        exit(1);
    }
}
$unknownVillageLength = madokmukto_bbs_geocode_expected_length('village');
if ($unknownVillageLength !== null) {
    fwrite(STDERR, "FAIL: BBS guide does not define a separate village code length.\n");
    exit(1);
}
echo 'PASS: ' . count($cases) . ' BBS Geocode validation cases; leading-zero preservation and village-code boundary verified.' . PHP_EOL;
