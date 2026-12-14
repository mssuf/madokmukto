<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/homepage_builder.php';

function preview_copy_assert($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Homepage preview/copy contract failed: ' . $message);
    }
}

$payload = madokmukto_homepage_default_payload();
$payload['sections']['news']['visible'] = false;
$payload['copy'] = [
    'hero_text' => [
        'bn' => 'সচেতন সমাজ গড়ি',
        'en' => 'Build an aware community',
    ],
    'about_title' => [
        'bn' => 'আমাদের পরিচয়',
    ],
];
$GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = $payload;

$resolved = madokmukto_homepage_public_payload();
preview_copy_assert($resolved['sections']['news']['visible'] === false, 'preview uses selected revision visibility');
preview_copy_assert($resolved['sections']['hero']['visible'] === true, 'preview preserves other section visibility');
preview_copy_assert(madokmukto_homepage_section_visible('news') === false, 'section renderer receives preview visibility');

$baseline = [
    'bn' => ['hero_text' => 'মূল বাংলা লেখা', 'about_title' => 'পুরোনো শিরোনাম', 'mission_title' => 'মূল মিশন'],
    'en' => ['hero_text' => 'Original English text', 'about_title' => 'Old heading', 'mission_title' => 'Original mission'],
];
$applied = madokmukto_homepage_apply_copy($baseline);
preview_copy_assert($applied['bn']['hero_text'] === 'সচেতন সমাজ গড়ি', 'Bangla preview copy is applied');
preview_copy_assert($applied['en']['hero_text'] === 'Build an aware community', 'English preview copy is applied');
preview_copy_assert($applied['bn']['about_title'] === 'আমাদের পরিচয়', 'single-language override applies only to supplied language');
preview_copy_assert($applied['en']['about_title'] === 'Old heading', 'missing translation retains existing fallback text');
preview_copy_assert($applied['bn']['mission_title'] === 'মূল মিশন' && $applied['en']['mission_title'] === 'Original mission', 'unmodified copy remains unchanged');

$empty = madokmukto_homepage_default_payload();
$GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = $empty;
$unchanged = madokmukto_homepage_apply_copy($baseline);
preview_copy_assert($unchanged === $baseline, 'empty draft copy preserves existing bilingual text');

$invalid = $empty;
$invalid['copy'] = ['unknown_field' => ['bn' => 'অবৈধ']];
$GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = $invalid;
$rejected = false;
try {
    madokmukto_homepage_public_payload();
} catch (InvalidArgumentException $exception) {
    $rejected = true;
}
preview_copy_assert($rejected, 'unknown copy keys are rejected in preview payload');

$unsafe = $empty;
$unsafe['copy'] = ['hero_text' => ['bn' => '<script>alert(1)</script>']];
$GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'] = $unsafe;
$rejected = false;
try {
    madokmukto_homepage_public_payload();
} catch (InvalidArgumentException $exception) {
    $rejected = true;
}
preview_copy_assert($rejected, 'HTML/script markup is rejected from preview copy');

unset($GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD']);
echo "PASS: Preview revision visibility, bilingual copy overrides, translation fallback, unchanged content and unsafe payload rejection\n";
