<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$user = admin_require_login();
admin_require_permission($user, 'website.seo.manage');
$pdo = admin_pdo();

$defaults = [
    'seo_title_bn' => 'মাদকমুক্ত ফাউন্ডেশন | গৌরীপুর, ময়মনসিংহ',
    'seo_title_en' => 'Madokmukto Foundation | Gauripur, Mymensingh',
    'seo_description_bn' => 'মাদকমুক্ত ফাউন্ডেশন—যুব উন্নয়ন, শিক্ষা, ক্রীড়া ও সামাজিক সচেতনতায় স্বেচ্ছাসেবী উদ্যোগ।',
    'seo_description_en' => 'Madokmukto Foundation in Gauripur, Mymensingh, Bangladesh supports youth development, education, sports and community awareness.',
];
$settings = $defaults;
$error = '';
$success = '';

try {
    $stmt = $pdo->prepare('SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN (?,?,?,?)');
    $stmt->execute(array_keys($defaults));
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = (string) ($row['setting_key'] ?? '');
        if (array_key_exists($key, $settings) && $row['setting_value'] !== null) {
            $settings[$key] = (string) $row['setting_value'];
        }
    }
} catch (Throwable $exception) {
    error_log('SEO settings read failed: ' . $exception->getMessage());
    $error = 'SEO সেটিংস পড়া যায়নি। ডেটাবেজ সংযোগ পরীক্ষা করুন।';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $submitted = [];
        foreach ($defaults as $key => $default) {
            $submitted[$key] = trim((string) ($_POST[$key] ?? ''));
        }
        $length = static function (string $value): int {
            if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
            $count = preg_match_all('/./us', $value, $matches);
            return $count === false ? PHP_INT_MAX : $count;
        };
        $hasMarkup = preg_match('/[<>]/u', implode('', $submitted)) === 1;
        if ($hasMarkup
            || $submitted['seo_title_bn'] === '' || $length($submitted['seo_title_bn']) > 120
            || $submitted['seo_title_en'] === '' || $length($submitted['seo_title_en']) > 120
            || $submitted['seo_description_bn'] === '' || $length($submitted['seo_description_bn']) > 320
            || $submitted['seo_description_en'] === '' || $length($submitted['seo_description_en']) > 320) {
            $error = 'SEO শিরোনাম ও বিবরণে HTML চিহ্ন ব্যবহার করা যাবে না। প্রয়োজনীয় তথ্য ও অক্ষরসীমা পরীক্ষা করুন।';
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
                admin_audit_required($pdo, (int) $user['id'], 'website_seo_settings_updated', 'site_settings', null);
                $pdo->commit();
                $settings = $submitted;
                $success = 'SEO সেটিংস সংরক্ষিত হয়েছে। পাবলিক হোমপেজ রিফ্রেশ করে পরিবর্তন দেখুন।';
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('SEO settings save failed: ' . $exception->getMessage());
                $error = 'SEO সেটিংস সংরক্ষণ করা যায়নি। কোনো পরিবর্তন প্রয়োগ করা হয়নি।';
            }
        }
    }
}

function seo_settings_field(string $key, string $label, array $settings, int $maxLength, bool $multiline = false)
{
    $value = admin_escape((string) ($settings[$key] ?? ''));
    echo '<div class="seo-setting-field"><label for="' . admin_escape($key) . '">' . admin_escape($label) . '</label>';
    if ($multiline) {
        echo '<textarea id="' . admin_escape($key) . '" name="' . admin_escape($key) . '" maxlength="' . $maxLength . '" rows="4" required>' . $value . '</textarea>';
    } else {
        echo '<input id="' . admin_escape($key) . '" name="' . admin_escape($key) . '" type="text" maxlength="' . $maxLength . '" value="' . $value . '" required>';
    }
    echo '<small>সর্বোচ্চ ' . $maxLength . ' অক্ষর</small></div>';
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>SEO সেটিংস | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="stylesheet" href="../assets/css/admin-seo-settings.css?v=20261214-seo1">
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'SEO সেটিংস', 'seo-settings'); ?>
<main id="admin-main-content" class="wrap seo-settings-page" tabindex="-1">
<section class="seo-settings-intro"><span class="eyebrow">SEARCH PRESENTATION</span><h1>SEO সেটিংস</h1><p>পাবলিক হোমপেজের বাংলা ও ইংরেজি সার্চ শিরোনাম এবং বিবরণ নিয়ন্ত্রণ করুন। বিদ্যমান নকশা, বিভাগ, URL, canonical ও robots নীতি অপরিবর্তিত থাকবে।</p></section>
<?php if ($error !== ''): ?><div class="seo-settings-alert error" role="alert"><?= admin_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="seo-settings-alert success" role="status"><?= admin_escape($success) ?></div><?php endif; ?>
<form method="post" class="seo-settings-form">
<input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>">
<section class="seo-settings-card"><div class="seo-settings-card-head"><span class="seo-settings-icon" aria-hidden="true">⌕</span><div><h2>বাংলা SEO তথ্য</h2><p>বাংলা ভাষা নির্বাচিত থাকলে হোমপেজে ব্যবহৃত হবে</p></div></div>
<?php seo_settings_field('seo_title_bn', 'SEO শিরোনাম (বাংলা)', $settings, 120); ?>
<?php seo_settings_field('seo_description_bn', 'SEO বিবরণ (বাংলা)', $settings, 320, true); ?>
</section>
<section class="seo-settings-card"><div class="seo-settings-card-head"><span class="seo-settings-icon" aria-hidden="true">⌕</span><div><h2>English SEO metadata</h2><p>Used on the public homepage when English is selected</p></div></div>
<?php seo_settings_field('seo_title_en', 'SEO title (English)', $settings, 120); ?>
<?php seo_settings_field('seo_description_en', 'SEO description (English)', $settings, 320, true); ?>
</section>
<div class="seo-settings-actions"><span>শিরোনাম ও বিবরণ নিরাপদ allowlist থেকে সংরক্ষিত হবে; কোনো HTML, script বা robots override গ্রহণ করা হয় না।</span><button type="submit">SEO সেটিংস সংরক্ষণ করুন</button></div>
</form>
</main></body></html>
