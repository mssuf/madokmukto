<?php
declare(strict_types=1);

/**
 * Public-facing, allowlisted site settings with safe defaults.
 * The homepage must remain available when the database is temporarily offline.
 */
function madokmukto_public_site_settings(): array
{
    $defaults = [
        'site_name_bn' => 'মাদকমুক্ত ফাউন্ডেশন',
        'site_name_en' => 'Madokmukto Foundation',
        'established_year' => '2015',
        'default_language' => 'bn',
        'site_tagline_bn' => 'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন',
        'site_tagline_en' => 'A non-political, voluntary and social development organization',
        'contact_email' => 'info@madokmuktofoundation.com',
        'contact_phone' => '',
        'address_bn' => 'ভূটিয়ারকোনা বাজার, মাওহা ইউনিয়ন, গৌরীপুর, ময়মনসিংহ, বাংলাদেশ',
        'address_en' => 'Bhutiyarkona Bazar, Mawha Union, Gauripur, Mymensingh, Bangladesh',
    ];

    try {
        $pdo = require __DIR__ . '/db.php';
        $keys = array_keys($defaults);
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $pdo->prepare(
            'SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN (' . $placeholders . ')'
        );
        $stmt->execute($keys);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if (array_key_exists($key, $defaults) && $row['setting_value'] !== null) {
                $value = trim((string) $row['setting_value']);
                if ($value !== '') {
                    $defaults[$key] = $value;
                }
            }
        }
    } catch (Throwable $error) {
        error_log('Public site settings unavailable; safe defaults retained: ' . $error->getMessage());
    }

    if (!in_array($defaults['default_language'], ['bn', 'en'], true)) {
        $defaults['default_language'] = 'bn';
    }
    if (!preg_match('/^(19|20|21)[0-9]{2}$/', $defaults['established_year'])) {
        $defaults['established_year'] = '2015';
    }
    if (!filter_var($defaults['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $defaults['contact_email'] = 'info@madokmuktofoundation.com';
    }

    return $defaults;
}
