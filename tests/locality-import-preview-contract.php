<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$read = function (string $path) use ($root): string {
    $value = file_get_contents($root . '/' . $path);
    if (!is_string($value)) { fwrite(STDERR, "FAIL: missing source {$path}\n"); exit(1); }
    return $value;
};
$script = $read('scripts/locality-import-preview.php');
$adapter = $read('includes/locality-import-adapter.php');
$sourceUrl = $read('includes/locality-source-url.php');
$bbs = $read('includes/bbs-geocode.php');
$bbsTest = $read('tests/bbs-geocode-contract.php');
$page = $read('admin/locality-import.php');
$migration = $read('database/migrations/030_locality_import_preview.sql');
$databaseUpdate = $read('admin/database-update.php');
$navigation = $read('includes/admin_layout.php');
$publicSections = $read('includes/public_sections.php');
$publicApi = $read('locality-options.php');
$submit = $read('community-submit.php');
$checks = [
    [$script, "if (PHP_SAPI !== 'cli')", 'CLI-only import runner'],
    [$script, "require_once dirname(__DIR__) . '/includes/bbs-geocode.php'", 'BBS geocode validation is loaded'],
    [$script, "'metropolitan-thana' => 'metropolitan_thana'", 'metropolitan thana is a distinct locality type'],
    [$script, 'source_code_system', 'staging stores the code-system identity'],
    [$script, 'BGISP_GEOCODE', 'BGISP code remains separate from BBS code'],
    [$script, 'madokmukto_validate_bbs_geocode', 'BBS code is validated by hierarchy level'],
    [$bbs, 'mouza_or_mahallah', 'BBS geocode segment parser'],
    [$bbsTest, 'division keeps leading zero', 'BBS leading-zero test'],
    [$script, 'hash_file(', 'input checksum'],
    [$script, "locality_import_parent_key(\$record, \$type)", 'source-aware immediate parent resolver'],
    [$adapter, "'village' => ['mouzaKey', 'wardKey', 'unionKey']", 'village flat parent keys prefer the closest locality level'],
    [$script, 'is_link(', 'reject symlink input'],
    [$script, "validation_status='duplicate_batch'", 'same-batch duplicate detection'],
    [$script, 'duplicate_existing', 'existing source-key duplicate detection'],
    [$script, 'Parent record batch-এ নেই', 'parent hierarchy validation'],
    [$script, 'sourceRefs', 'source evidence inspection'],
    [$script, 'low_confidence_name_match', 'low-confidence source matches remain review warnings'],
    [$script, 'legacy_without_bbs_code', 'legacy rows without BBS codes remain review warnings'],
    [$script, 'Canonical locality table was not changed.', 'preview does not write canonical localities'],
    [$page, "admin_require_permission(\$user, 'community.import')", 'permission-protected preview dashboard'],
    [$page, 'LIMIT 50 OFFSET', 'candidate pagination'],
    [$page, 'admin_escape', 'escaped output'],
    [$page, "locality_import_safe_source_url((string) (\$selectedBatch['source_url'] ?? ''))", 'source URL is validated before rendering'],
    [$page, 'উৎস URL নিরাপত্তার কারণে লিংক হিসেবে দেখানো হচ্ছে না', 'unsafe source URLs are not rendered as links'],
    [$sourceUrl, "['http', 'https']", 'source URL scheme allowlist'],
    [$sourceUrl, "FILTER_VALIDATE_URL", 'source URL must be absolute and syntactically valid'],
    [$migration, 'locality_import_batches', 'batch staging table'],
    [$migration, 'locality_import_candidates', 'candidate staging table'],
    [$read('database/migrations/031_bbs_bgisp_geocode_systems.sql'), 'metropolitan_thana', 'migration keeps metropolitan thana distinct'],
    [$migration, 'ON DELETE CASCADE', 'batch candidate lifecycle'],
    [$databaseUpdate, "'030' => '030_locality_import_preview.sql'", 'migration allowlist'],
    [$navigation, "'locality-import.php', 'community.import'", 'Admin navigation'],
    [$publicSections, 'locality-options.php?mode=top', 'public locality picker lazily loads divisions'],
    [$publicSections, 'locality-options.php?mode=children', 'public locality picker loads each administrative child level'],
    [$publicSections, 'function requestAll(url,page,items)', 'public locality picker retrieves every bounded API page'],
    [$publicSections, "requestAll('locality-options.php?mode=children", 'public locality picker paginates administrative children'],
    [$publicSections, "requestAll('locality-options.php?mode=places", 'public locality picker paginates place and ward descendants'],
    [$publicSections, 'requestAll(url)', 'public locality picker paginates root search results'],
    [$publicSections, 'locality-options.php?mode=places', 'public locality picker loads selected area descendants'],
    [$publicApi, 'LIMIT " . ($perPage + 1) . " OFFSET " . $offset', 'public locality endpoint uses bounded descendant pages'],
    [$publicApi, 'min(1000', 'public locality endpoint caps the maximum page size'],
    [$publicApi, 'function locality_page_payload', 'public locality endpoint returns pagination metadata'],
    [$publicApi, 'LIMIT 20', 'public division response is bounded'],
    [$publicApi, "'metropolitan_thana'", 'public selector accepts metropolitan thana as an administrative root'],
    [$publicApi, 'if ($mode === \'roots\')', 'public locality API provides searchable administrative roots'],
    [$publicApi, "parent_id IS NULL AND locality_type IN ('union','municipality')", 'legacy root fallback is limited to registered top-level unions and municipalities'],
    [$publicApi, "name_bn LIKE ? OR name_en LIKE ?", 'public administrative root search uses bound parameters'],
    [$publicApi, 'mb_strlen($search) < 2', 'public root search requires at least two characters'],
    [$publicApi, 'LIMIT " . ($perPage + 1) . " OFFSET " . $offset', 'public root search uses bounded pages'],
    [$publicSections, "if(division&&district&&admin)", 'full administrative cascade is initialized only when its controls exist'],
    [$publicSections, "else if(rootSearch)", 'issue form uses its own searchable root picker without requiring absent cascade controls'],
    [$publicSections, "mode=roots&scope=legacy", 'household form falls back to existing legacy root records when nationwide divisions are not seeded'],
    [$publicSections, "rootSearch.addEventListener('input'", 'issue form search input loads matching administrative roots'],
    [$publicSections, 'নিবন্ধিত ইউনিয়ন / পৌরসভা নির্বাচন করুন', 'legacy fallback clearly labels the limited registered locality list'],
    [$submit, "['union','municipality','city_corporation','thana','metropolitan_thana']", 'public submission validates all supported administrative root types'],

    [$page, 'https://gis.gov.bd/', 'Admin links to official BGISP source'],
    [$page, 'BBS Geocode স্তর', 'Admin explains BBS geocode hierarchy'],
];
foreach ($checks as $check) {
    if (strpos($check[0], $check[1]) === false) {
        fwrite(STDERR, "FAIL: {$check[2]}\n");
        exit(1);
    }
}
if (strpos($publicSections, 'community-locality-data') !== false
    || strpos($publicSections, '$communityLocalities=$pdo->query') !== false) {
    fwrite(STDERR, "FAIL: public page must not preload the nationwide locality table\n");
    exit(1);
}
if (strpos($script, 'INSERT INTO community_localities') !== false
    || strpos($script, 'UPDATE community_localities') !== false
    || strpos($script, 'DELETE FROM community_localities') !== false) {
    fwrite(STDERR, "FAIL: preview runner must not mutate canonical locality rows\n");
    exit(1);
}
require_once $root . '/includes/locality-source-url.php';
$sourceUrlCases = [
    ['https source accepted', 'https://bbs.gov.bd/dataset', 'https://bbs.gov.bd/dataset'],
    ['http source accepted', 'http://gis.gov.bd/export', 'http://gis.gov.bd/export'],
    ['javascript URL rejected', 'javascript:alert(1)', null],
    ['data URL rejected', 'data:text/html,hello', null],
    ['protocol-relative URL rejected', '//evil.example/path', null],
    ['URL with embedded credentials rejected', 'https://user:pass@example.org/data', null],
    ['URL with whitespace rejected', "https://example.org/\\nunsafe", null],
    ['relative URL rejected', '/relative/path', null],
];
foreach ($sourceUrlCases as $case) {
    $actual = locality_import_safe_source_url($case[1]);
    if ($actual !== $case[2]) {
        fwrite(STDERR, "FAIL: {$case[0]}\\n");
        exit(1);
    }
}
require_once $root . '/includes/locality-import-adapter.php';
require_once $root . '/includes/bbs-geocode.php';
$parentCases = [
    ['village localArea beats upazila administrativeArea', [
        'relations' => [
            'administrativeArea' => ['kind' => 'upazila', 'key' => 'upazila:1'],
            'localArea' => ['kind' => 'union', 'key' => 'union:1'],
        ],
    ], 'village', 'union:1'],
    ['village localArea ward beats flattened union ancestor', [
        'relations' => ['localArea' => ['kind' => 'ward', 'key' => 'ward:1']],
        'unionKey' => 'union:1',
    ], 'village', 'ward:1'],
    ['village localArea mouza beats flattened union ancestor', [
        'relations' => ['localArea' => ['kind' => 'mouza', 'key' => 'mouza:1']],
        'unionKey' => 'union:1',
    ], 'village', 'mouza:1'],
    ['village flat mouza key beats union ancestor', [
        'mouzaKey' => 'mouza:1',
        'unionKey' => 'union:1',
    ], 'village', 'mouza:1'],
    ['mouza flat ward key beats union ancestor', [
        'wardKey' => 'ward:1',
        'unionKey' => 'union:1',
    ], 'mouza', 'ward:1'],
    ['village direct unionKey remains fallback', [
        'upazilaKey' => 'upazila:1',
        'unionKey' => 'union:1',
    ], 'village', 'union:1'],
    ['union resolves immediate upazila', [
        'relations' => ['administrativeArea' => ['kind' => 'upazila', 'key' => 'upazila:2']],
    ], 'union', 'upazila:2'],
    ['upazila resolves zilla', ['zillaKey' => 'zilla:3'], 'upazila', 'zilla:3'],
    ['explicit parentKey is preserved', [
        'parentKey' => 'union:explicit',
        'unionKey' => 'union:fallback',
    ], 'village', 'union:explicit'],
    ['relations parentKey is preserved', [
        'relations' => ['parentKey' => 'union:relation-parent'],
    ], 'village', 'union:relation-parent'],
    ['missing immediate parent is not guessed', [
        'relations' => ['administrativeArea' => ['kind' => 'upazila', 'key' => 'upazila:4']],
    ], 'village', ''],
];
foreach ($parentCases as $case) {
    $actual = locality_import_parent_key($case[1], $case[2]);
    if ($actual !== $case[3]) {
        fwrite(STDERR, "FAIL: {$case[0]}; expected {$case[3]}, got {$actual}\\n");
        exit(1);
    }
}
if (locality_import_text_length(str_repeat('ক', 181)) !== 181) {
    fwrite(STDERR, "FAIL: Bengali character length must count Unicode characters, not bytes.\\n");
    exit(1);
}
echo "PASS: " . count($checks) . " locality import preview/public lazy-loading contracts, "
    . count($parentCases) . " immediate-parent resolution cases, " . count($sourceUrlCases) . " source URL safety cases, and Unicode name-length validation\\n";
