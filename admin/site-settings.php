<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$user = admin_require_login();
admin_require_permission($user, 'website.settings.manage');
$pdo = admin_pdo();

$defaults = [
    'site_name_bn' => 'মাদকমুক্ত ফাউন্ডেশন',
    'site_name_en' => 'Madokmukto Foundation',
    'established_year' => '2015',
    'default_language' => 'bn',
    'site_tagline_bn' => 'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন',
    'site_tagline_en' => 'A non-political, voluntary and social development organization',
    'contact_email' => 'info@madokmuktofoundation.com',
    'facebook_url' => 'https://www.facebook.com/share/1CmDEsZtY7/',
    'contact_phone' => '',
    'address_bn' => 'ভূটিয়ারকোনা বাজার, মাওহা ইউনিয়ন, গৌরীপুর, ময়মনসিংহ, বাংলাদেশ',
    'address_en' => 'Bhutiyarkona Bazar, Mawha Union, Gauripur, Mymensingh, Bangladesh',
];
$settings = $defaults;
$error = '';
$success = '';

try {
    $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = (string) ($row['setting_key'] ?? '');
        if (array_key_exists($key, $settings) && $row['setting_value'] !== null) {
            $settings[$key] = (string) $row['setting_value'];
        }
    }
} catch (Throwable $exception) {
    error_log('Website settings read failed: ' . $exception->getMessage());
    $error = 'ওয়েবসাইট সেটিংস পড়া যায়নি। ডেটাবেজ সংযোগ পরীক্ষা করুন।';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $submitted = [];
        foreach ($defaults as $key => $default) {
            $submitted[$key] = trim((string) ($_POST[$key] ?? ''));
        }

        $length = static function (string $value): int { return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value); };
        if ($submitted['site_name_bn'] === '' || $length($submitted['site_name_bn']) > 120
            || $submitted['site_name_en'] === '' || strlen($submitted['site_name_en']) > 120
            || !preg_match('/^(19|20|21)[0-9]{2}$/', $submitted['established_year'])
            || !in_array($submitted['default_language'], ['bn', 'en'], true)
            || $submitted['site_tagline_bn'] === '' || $length($submitted['site_tagline_bn']) > 250
            || $submitted['site_tagline_en'] === '' || strlen($submitted['site_tagline_en']) > 250
            || !filter_var($submitted['contact_email'], FILTER_VALIDATE_EMAIL)
            || strlen($submitted['contact_email']) > 190
            || ($submitted['facebook_url'] !== '' && (!filter_var($submitted['facebook_url'], FILTER_VALIDATE_URL)
                || parse_url($submitted['facebook_url'], PHP_URL_SCHEME) !== 'https'
                || !in_array(strtolower((string) parse_url($submitted['facebook_url'], PHP_URL_HOST)), ['facebook.com', 'www.facebook.com', 'm.facebook.com'], true)
                || strlen($submitted['facebook_url']) > 500))
            || strlen($submitted['contact_phone']) > 40
            || $length($submitted['address_bn']) > 300
            || strlen($submitted['address_en']) > 300) {
            $error = 'এক বা একাধিক তথ্য সঠিক নয়। প্রয়োজনীয় ঘর, ইমেইল, বছর ও সর্বোচ্চ দৈর্ঘ্য পরীক্ষা করুন।';
        } else {
            try {
                $pdo->beginTransaction();
                $save = $pdo->prepare(
                    'INSERT INTO site_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
                );
                foreach ($submitted as $key => $value) {
                    $save->execute(['setting_key' => $key, 'setting_value' => $value]);
                }
                admin_audit_required($pdo, (int) $user['id'], 'website_settings_updated', 'site_settings', null);
                $pdo->commit();
                $settings = $submitted;
                $success = 'ওয়েবসাইট সেটিংস সফলভাবে সংরক্ষিত হয়েছে। পাবলিক হোমপেজে পরিবর্তন দেখতে রিফ্রেশ করুন।';
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Website settings save failed: ' . $exception->getMessage());
                $error = 'সেটিংস সংরক্ষণ করা যায়নি। কোনো পরিবর্তন প্রয়োগ করা হয়নি।';
            }
        }
    }
}

function site_settings_field(string $key, string $label, array $settings, string $type = 'text', int $maxLength = 250)
{
    echo '<div class="site-setting-field"><label for="' . admin_escape($key) . '">' . admin_escape($label) . '</label>';
    echo '<input id="' . admin_escape($key) . '" name="' . admin_escape($key) . '" type="' . admin_escape($type)
        . '" maxlength="' . $maxLength . '" value="' . admin_escape((string) ($settings[$key] ?? '')) . '"'
        . (in_array($key, ['site_name_bn', 'site_name_en', 'established_year', 'site_tagline_bn', 'site_tagline_en', 'contact_email'], true) ? ' required' : '') . '></div>';
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>ওয়েবসাইট সেটিংস | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="stylesheet" href="../assets/css/admin-site-settings.css?v=20261214-settings1">
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'ওয়েবসাইট সেটিংস', 'site-settings'); ?>
<main id="admin-main-content" class="wrap site-settings-page" tabindex="-1">
<section class="site-settings-intro"><span class="eyebrow">WEBSITE CONTROL</span><h1>ওয়েবসাইট সেটিংস</h1><p>প্রতিষ্ঠানের পরিচিতি, ভাষা ও যোগাযোগের তথ্য নিয়ন্ত্রণ করুন। বিদ্যমান হোমপেজের নকশা ও বিভাগ অপরিবর্তিত থাকবে।</p></section>
<?php if ($error !== ''): ?><div class="site-settings-alert error" role="alert"><?= admin_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="site-settings-alert success" role="status"><?= admin_escape($success) ?></div><?php endif; ?>
<form method="post" class="site-settings-form">
<input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>">
<section class="site-settings-card"><div class="site-settings-card-head"><span class="site-settings-icon" aria-hidden="true">⌂</span><div><h2>প্রতিষ্ঠানের পরিচিতি</h2><p>বাংলা ও ইংরেজি নাম এবং প্রতিষ্ঠাবর্ষ</p></div></div><div class="site-settings-grid">
<?php site_settings_field('site_name_bn', 'প্রতিষ্ঠানের নাম (বাংলা)', $settings, 'text', 120); ?>
<?php site_settings_field('site_name_en', 'Organization name (English)', $settings, 'text', 120); ?>
<?php site_settings_field('established_year', 'প্রতিষ্ঠাবর্ষ', $settings, 'number', 4); ?>
<div class="site-setting-field"><label for="default_language">ডিফল্ট ভাষা</label><select id="default_language" name="default_language"><option value="bn"<?= $settings['default_language'] === 'bn' ? ' selected' : '' ?>>বাংলা</option><option value="en"<?= $settings['default_language'] === 'en' ? ' selected' : '' ?>>English</option></select></div>
</div></section>
<section class="site-settings-card"><div class="site-settings-card-head"><span class="site-settings-icon" aria-hidden="true">✎</span><div><h2>স্লোগান ও পরিচিতি</h2><p>হোমপেজের পরিচিতি অংশে ব্যবহৃত হবে</p></div></div><div class="site-settings-grid">
<?php site_settings_field('site_tagline_bn', 'পরিচিতি (বাংলা)', $settings, 'text', 250); ?>
<?php site_settings_field('site_tagline_en', 'Organization tagline (English)', $settings, 'text', 250); ?>
</div></section>
<section class="site-settings-card"><div class="site-settings-card-head"><span class="site-settings-icon" aria-hidden="true">◎</span><div><h2>যোগাযোগের তথ্য</h2><p>পাবলিক হোমপেজে যোগাযোগের তথ্য ও Facebook লিংক প্রদর্শিত হবে</p></div></div><div class="site-settings-grid">
<?php site_settings_field('contact_email', 'যোগাযোগের ইমেইল', $settings, 'email', 190); ?>
<?php site_settings_field('facebook_url', 'Facebook পেজ/প্রোফাইল লিংক', $settings, 'url', 500); ?>
<?php site_settings_field('contact_phone', 'যোগাযোগের ফোন', $settings, 'tel', 40); ?>
<?php site_settings_field('address_bn', 'ঠিকানা (বাংলা)', $settings, 'text', 300); ?>
<?php site_settings_field('address_en', 'Address (English)', $settings, 'text', 300); ?>
</div></section>
<div class="site-settings-actions"><span>সংরক্ষণ করলে পরিবর্তন ডেটাবেজে একসঙ্গে প্রয়োগ হবে এবং অডিট লগে নথিভুক্ত হবে।</span><button type="submit">সেটিংস সংরক্ষণ করুন</button></div>
</form>
</main></body></html>
