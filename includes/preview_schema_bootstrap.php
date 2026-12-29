<?php
declare(strict_types=1);

/**
 * Idempotent schema bootstrap for the isolated Render Preview database only.
 * Never run against Production or an arbitrary database.
 */
$previewPort = (string) ($db['port'] ?? '');
if (getenv('MADOKMUKTO_PREVIEW_MODE') !== '1'
    || ($db['host'] ?? '') !== 'mysql.gb.stackcp.com'
    || ($db['name'] ?? '') !== 'Preview-3939667f'
    || $previewPort !== '46419') {
    throw new RuntimeException('Preview schema bootstrap refused: database identity check failed.');
}

$pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(120) NOT NULL,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$settings = [
    'site_name_bn' => 'মাদকমুক্ত ফাউন্ডেশন',
    'site_name_en' => 'Madokmukto Foundation',
    'established_year' => '2015',
    'default_language' => 'bn',
];
$settingInsert = $pdo->prepare(
    'INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)'
);
foreach ($settings as $key => $value) {
    $settingInsert->execute(['setting_key' => $key, 'setting_value' => $value]);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS site_menu_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_location ENUM('header','footer') NOT NULL,
    label_bn VARCHAR(120) NOT NULL,
    label_en VARCHAR(120) NOT NULL,
    href VARCHAR(500) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_cta TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_menu_location_href (menu_location, href),
    KEY idx_site_menu_visible_order (menu_location, is_active, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$menuItems = [
    ['header', 'হোম', 'Home', '#home', 10, 0],
    ['header', 'আমাদের সম্পর্কে', 'About', '#about', 20, 0],
    ['header', 'কার্যক্রম', 'Our Work', '#work', 30, 0],
    ['header', 'সংবাদ', 'News', '#news', 40, 0],
    ['header', 'কার্যক্রম', 'Activities', '#activities', 50, 0],
    ['header', 'গ্যালারি', 'Gallery', '#gallery', 60, 0],
    ['header', 'তথ্য', 'Info', '#pages', 70, 0],
    ['header', 'জনকল্যাণ তথ্য', 'Community data', '#community-submit', 80, 0],
    ['header', 'যুক্ত হোন', 'Join', 'join.php', 90, 0],
    ['header', 'সহযোগিতা', 'Donate', 'donate.php', 100, 0],
    ['header', 'যোগাযোগ', 'Contact', 'contact.php', 110, 1],
    ['footer', 'আমাদের সম্পর্কে', 'About', '#about', 10, 0],
    ['footer', 'আমাদের কার্যক্রম', 'Our Work', '#work', 20, 0],
    ['footer', 'সংবাদ', 'News', '#news', 30, 0],
    ['footer', 'কার্যক্রম', 'Activities', '#activities', 40, 0],
    ['footer', 'সাধারণ জিজ্ঞাসা', 'FAQs', '#faq', 50, 0],
    ['footer', 'গোপনীয়তা নীতি', 'Privacy policy', 'privacy.php', 60, 0],
    ['footer', 'ব্যবহারের শর্তাবলি', 'Terms of use', 'terms.php', 70, 0],
];
$menuInsert = $pdo->prepare(
    'INSERT IGNORE INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
     VALUES (?, ?, ?, ?, ?, 1, ?)'
);
foreach ($menuItems as $item) {
    $menuInsert->execute($item);
}

/**
 * Login throttling is required by includes/admin_auth.php. Provision it only
 * after the same strict Preview database identity guard above has passed.
 */
$pdo->exec("CREATE TABLE IF NOT EXISTS admin_login_limits (
    bucket_hash CHAR(64) NOT NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    locked_until DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (bucket_hash),
    KEY idx_admin_login_lock (locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
