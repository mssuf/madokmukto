<?php
declare(strict_types=1);

/**
 * Founder profile contract test.
 * Exercises the actual profile data and JSON-LD generator without requiring
 * production database credentials or publishing any unverified social URLs.
 */
$root = dirname(__DIR__);
$profile = require $root . '/founder/includes/profile-data.php';
$policy = require $root . '/founder/includes/source-policy.php';
require_once $root . '/founder/includes/seo.php';

function founder_test_assert(bool $condition, string $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . PHP_EOL);
        exit(1);
    }
}

founder_test_assert(($profile['name_bn'] ?? '') === 'অনিক আহমেদ মানিক', 'approved Bengali founder name');
founder_test_assert(($profile['name_en'] ?? '') === 'Anik Ahmed Manik', 'approved English founder name');
founder_test_assert(($profile['profile_url'] ?? '') === 'https://madokmuktofoundation.com/founder/founder.php', 'canonical founder profile URL');
founder_test_assert(($profile['established_year'] ?? '') === '2015', 'approved organization establishment year');
founder_test_assert(isset($profile['same_as']) && is_array($profile['same_as']), 'same_as must be an explicit array');
founder_test_assert(empty($profile['same_as']), 'unverified social URLs must not be fabricated');
founder_test_assert(($policy['automatic_publication'] ?? true) === false, 'automatic publication must remain disabled');
founder_test_assert(($policy['collect_private_content'] ?? true) === false, 'private content collection must remain disabled');
founder_test_assert(($policy['require_human_verification'] ?? false) === true, 'human verification must be required');

foreach (['bn', 'en'] as $language) {
    $description = $language === 'bn' ? 'প্রতিষ্ঠাতা পরিচিতি' : 'Founder profile';
    $decoded = json_decode(founder_schema_json($profile, $description, $language), true);
    founder_test_assert(is_array($decoded), 'JSON-LD must decode for ' . $language);
    founder_test_assert(($decoded['@context'] ?? '') === 'https://schema.org', 'Schema.org context for ' . $language);
    founder_test_assert(isset($decoded['@graph']) && count($decoded['@graph']) === 3, 'Person, NGO and ProfilePage graph for ' . $language);
    $types = array_column($decoded['@graph'], '@type');
    founder_test_assert(in_array('Person', $types, true), 'Person node for ' . $language);
    founder_test_assert(in_array('NGO', $types, true), 'NGO node for ' . $language);
    founder_test_assert(in_array('ProfilePage', $types, true), 'ProfilePage node for ' . $language);
    $person = $decoded['@graph'][0];
    founder_test_assert(!isset($person['sameAs']), 'sameAs omitted when no verified profile URLs exist');
}

$page = file_get_contents($root . '/founder/founder.php');
$sitemap = file_get_contents($root . '/sitemap.php');
$menu = file_get_contents($root . '/includes/site_menu.php');
founder_test_assert(is_string($page) && strpos($page, "founder_schema_json(") !== false, 'founder page must emit generated JSON-LD');
founder_test_assert(strpos($page, '<link rel="canonical"') !== false, 'founder page canonical metadata');
founder_test_assert(strpos($page, 'name="description"') !== false, 'founder page description metadata');
founder_test_assert(strpos($page, '/founder/assets/css/founder.css') !== false, 'founder page local stylesheet');
founder_test_assert(strpos($page, '/founder/assets/js/founder.js') !== false, 'founder page local JavaScript');
founder_test_assert(strpos($page, "madokmukto_site_menu_items") === false, 'founder page must not inherit main website navigation data');
founder_test_assert(strpos($page, "'href' => '#founder-home'") !== false, 'founder navigation starts at founder page hero');
founder_test_assert(strpos($page, "'href' => '#founder-profile'") !== false, 'founder navigation includes profile section');
founder_test_assert(strpos($page, "'href' => '#founder-mission'") !== false, 'founder navigation includes mission section');
founder_test_assert(strpos($page, "'href' => '#founder-journey'") !== false, 'founder navigation includes journey section');
founder_test_assert(strpos($page, "'href' => '#founder-contact'") !== false, 'founder navigation includes contact section');
founder_test_assert(strpos($page, 'id="founder-home"') !== false && strpos($page, 'id="founder-profile"') !== false
    && strpos($page, 'id="founder-mission"') !== false && strpos($page, 'id="founder-journey"') !== false
    && strpos($page, 'id="founder-contact"') !== false, 'all founder navigation targets exist on the page');
founder_test_assert(strpos($sitemap, 'founder/founder.php') !== false, 'founder URL included in dynamic sitemap');
founder_test_assert(strpos($menu, 'Founder profile is intentionally not part of the public header navigation.') !== false, 'founder page excluded from header navigation');

echo "PASS: founder profile data, bilingual Person/NGO/ProfilePage JSON-LD, SEO metadata, sitemap, navigation and safe source policy." . PHP_EOL;
