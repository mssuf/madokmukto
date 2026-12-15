<?php
declare(strict_types=1);
require __DIR__ . '/../includes/homepage_builder.php';

function expect_homepage_exception(callable $callback, string $label)
{
    try { $callback(); } catch (InvalidArgumentException $expected) { return; }
    throw new RuntimeException('Expected validation failure: ' . $label);
}
$default = madokmukto_homepage_default_payload();
$valid = $default;
$valid['copy'] = ['hero_text' => ['bn' => 'সচেতন সমাজ গড়ি', 'en' => 'Build an aware community']];
$clean = madokmukto_homepage_validate_payload($valid);
if ($clean['copy']['hero_text']['bn'] !== 'সচেতন সমাজ গড়ি') throw new RuntimeException('Bengali text did not round-trip.');
if ($clean['copy']['hero_text']['en'] !== 'Build an aware community') throw new RuntimeException('English text did not round-trip.');
// MySQL JSON may normalize object key order; payload validation must be order-independent.
$mysqlNormalized = ['copy' => $valid['copy'], 'sections' => $valid['sections'], 'schema_version' => 1];
if (madokmukto_homepage_validate_payload($mysqlNormalized)['copy']['hero_text']['bn'] !== 'সচেতন সমাজ গড়ি') {
    throw new RuntimeException('MySQL-normalized JSON key order compatibility failed.');
}
$legacy = ['schema_version' => 1, 'sections' => $default['sections']];
if (madokmukto_homepage_validate_payload($legacy)['copy'] !== []) throw new RuntimeException('Legacy visibility-only payload compatibility failed.');
$unknown = $valid; $unknown['copy']['unlisted_field'] = ['bn' => 'test'];
expect_homepage_exception(static function () use ($unknown) { madokmukto_homepage_validate_payload($unknown); }, 'unknown field');
$markup = $valid; $markup['copy']['hero_text']['bn'] = '<script>alert(1)</script>';
expect_homepage_exception(static function () use ($markup) { madokmukto_homepage_validate_payload($markup); }, 'markup');
$unicodeLimit = $valid; $unicodeLimit['copy']['hero_text']['bn'] = str_repeat('ক', 500);
if (madokmukto_homepage_validate_payload($unicodeLimit)['copy']['hero_text']['bn'] !== str_repeat('ক', 500)) throw new RuntimeException('500 Bengali characters should fit the Unicode limit.');
$tooLong = $valid; $tooLong['copy']['hero_text']['bn'] = str_repeat('ক', 501);
expect_homepage_exception(static function () use ($tooLong) { madokmukto_homepage_validate_payload($tooLong); }, 'unicode length');
$badSection = $valid; $badSection['sections']['hero']['visible'] = 'yes';
expect_homepage_exception(static function () use ($badSection) { madokmukto_homepage_validate_payload($badSection); }, 'section type');
echo "PASS: bilingual text allowlist, Unicode limits, markup rejection, legacy payload compatibility and section validation\n";

 
$navigationPayload = madokmukto_homepage_default_payload();
$navigationPayload['sections']['hero']['visible'] = false;
$navigationPayload['sections']['about']['visible'] = false;
$navigationPayload['sections']['work']['visible'] = false;
$navigationPayload['sections']['activities']['visible'] = false;
$navigationPayload['sections']['contact']['visible'] = false;
$GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = $navigationPayload;
if (madokmukto_homepage_section_href('hero', '/') !== '/') throw new RuntimeException('Hidden hero must use a safe homepage fallback.');
if (madokmukto_homepage_section_href('about', 'organization.php') !== 'organization.php') throw new RuntimeException('Hidden About section must use the organization page fallback.');
if (madokmukto_homepage_section_href('work', 'news.php') !== 'news.php') throw new RuntimeException('Hidden Work section must use a safe content fallback.');
if (madokmukto_homepage_section_href('contact', 'contact.php') !== 'contact.php') throw new RuntimeException('Hidden Contact section must use the contact page fallback.');
if (madokmukto_homepage_section_href('unknown', '/') !== '/') throw new RuntimeException('Unknown section must use the supplied safe fallback.');
$navigationPayload['sections']['hero']['visible'] = true;
$navigationPayload['sections']['about']['visible'] = true;
$GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = $navigationPayload;
if (madokmukto_homepage_section_href('hero', '/') !== '#home') throw new RuntimeException('Visible hero must use its rendered home anchor.');
if (madokmukto_homepage_section_href('about', 'organization.php') !== '#about') throw new RuntimeException('Visible About section should retain its in-page anchor.');
unset($GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD']);
echo "PASS: homepage navigation falls back safely when builder sections are hidden\n";
