<?php
declare(strict_types=1);

/**
 * BBS geographic-code structure documented in the BBS 2026 user guide:
 * Division(2) + Zila(2) + Upazila/Thana/Pourashava/City Corporation(2)
 * + Union/Ward(2) + Mauza/Mahallah(3).
 * Keep every segment as a string so leading zeroes are never discarded.
 */
function madokmukto_bbs_geocode_segments(string $code): ?array
{
    $digits = preg_replace('/[\\s-]+/u', '', trim($code));
    if (!is_string($digits) || !preg_match('/^(?:\\d{2}|\\d{4}|\\d{6}|\\d{8}|\\d{11})$/D', $digits)) {
        return null;
    }
    return [
        'division' => substr($digits, 0, 2),
        'zilla' => substr($digits, 2, 2),
        'admin_area' => substr($digits, 4, 2),
        'union_or_ward' => substr($digits, 6, 2),
        'mouza_or_mahallah' => strlen($digits) === 11 ? substr($digits, 8, 3) : null,
        'length' => strlen($digits),
        'normalized' => $digits,
    ];
}

function madokmukto_bbs_geocode_expected_length(string $localityType): ?int
{
    $lengths = [
        'division' => 2,
        'district' => 4,
        'upazila' => 6,
        'thana' => 6,
        'metropolitan_thana' => 6,
        'city_corporation' => 6,
        'municipality' => 6,
        'union' => 8,
        'ward' => 8,
        'mouza' => 11,
        'neighbourhood' => 11,
    ];
    return $lengths[$localityType] ?? null;
}

function madokmukto_validate_bbs_geocode(string $code, string $localityType): array
{
    $segments = madokmukto_bbs_geocode_segments($code);
    if ($segments === null) {
        return ['valid' => false, 'message' => 'BBS Geocode ২, ৪, ৬, ৮ বা ১১ সংখ্যার numeric code হতে হবে; মূল কোড string হিসেবে দিতে হবে।'];
    }
    $expected = madokmukto_bbs_geocode_expected_length($localityType);
    if ($expected === null) {
        return [
            'valid' => true,
            'review' => true,
            'segments' => $segments,
            'message' => 'এই locality type-এর জন্য BBS 2026 guide-এ পৃথক code length নির্দিষ্ট নেই; source-native identifier আলাদাভাবে যাচাই করুন।',
        ];
    }
    if ((int) $segments['length'] !== $expected) {
        return [
            'valid' => false,
            'segments' => $segments,
            'message' => 'BBS স্তর অনুযায়ী ' . $localityType . ' code ' . $expected . ' digit হওয়া উচিত; পাওয়া গেছে ' . $segments['length'] . ' digit।',
        ];
    }
    return ['valid' => true, 'review' => false, 'segments' => $segments, 'message' => 'BBS Geocode স্তর ও দৈর্ঘ্য মিলে গেছে।'];
}
