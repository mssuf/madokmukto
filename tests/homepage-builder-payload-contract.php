<?php
declare(strict_types=1);
require __DIR__ . '/../includes/homepage_builder.php';

function expect_homepage_exception(callable $callback, string $label): void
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
$legacy = ['schema_version' => 1, 'sections' => $default['sections']];
if (madokmukto_homepage_validate_payload($legacy)['copy'] !== []) throw new RuntimeException('Legacy visibility-only payload compatibility failed.');
$unknown = $valid; $unknown['copy']['unlisted_field'] = ['bn' => 'test'];
expect_homepage_exception(static function () use ($unknown): void { madokmukto_homepage_validate_payload($unknown); }, 'unknown field');
$markup = $valid; $markup['copy']['hero_text']['bn'] = '<script>alert(1)</script>';
expect_homepage_exception(static function () use ($markup): void { madokmukto_homepage_validate_payload($markup); }, 'markup');
$tooLong = $valid; $tooLong['copy']['hero_text']['bn'] = str_repeat('ক', 501);
expect_homepage_exception(static function () use ($tooLong): void { madokmukto_homepage_validate_payload($tooLong); }, 'unicode length');
$badSection = $valid; $badSection['sections']['hero']['visible'] = 'yes';
expect_homepage_exception(static function () use ($badSection): void { madokmukto_homepage_validate_payload($badSection); }, 'section type');
echo "PASS: bilingual text allowlist, Unicode limits, markup rejection, legacy payload compatibility and section validation\n";
