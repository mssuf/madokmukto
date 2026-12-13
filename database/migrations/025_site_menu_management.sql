-- Managed public header/footer menus. Existing public links are seeded idempotently.
CREATE TABLE IF NOT EXISTS site_menu_items (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'হোম', 'Home', '#home', 10, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#home');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'আমাদের সম্পর্কে', 'About', '#about', 20, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#about');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'কার্যক্রম', 'Our Work', '#work', 30, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#work');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'সংবাদ', 'News', '#news', 40, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#news');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'কার্যক্রম', 'Activities', '#activities', 50, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#activities');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'গ্যালারি', 'Gallery', '#gallery', 60, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#gallery');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'তথ্য', 'Info', '#pages', 70, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#pages');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'জনকল্যাণ তথ্য', 'Community data', '#community-submit', 80, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='#community-submit');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'যুক্ত হোন', 'Join', 'join.php', 90, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='join.php');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'সহযোগিতা', 'Donate', 'donate.php', 100, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='donate.php');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'header', 'যোগাযোগ', 'Contact', 'contact.php', 110, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='header' AND href='contact.php');

INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'আমাদের সম্পর্কে', 'About', '#about', 10, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='#about');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'আমাদের কার্যক্রম', 'Our Work', '#work', 20, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='#work');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'সংবাদ', 'News', '#news', 30, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='#news');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'কার্যক্রম', 'Activities', '#activities', 40, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='#activities');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'সাধারণ জিজ্ঞাসা', 'FAQs', '#faq', 50, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='#faq');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'গোপনীয়তা নীতি', 'Privacy policy', 'privacy.php', 60, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='privacy.php');
INSERT INTO site_menu_items (menu_location, label_bn, label_en, href, sort_order, is_active, is_cta)
SELECT 'footer', 'ব্যবহারের শর্তাবলি', 'Terms of use', 'terms.php', 70, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM site_menu_items WHERE menu_location='footer' AND href='terms.php');