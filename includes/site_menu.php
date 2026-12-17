<?php
declare(strict_types=1);

/** Read only allowlisted menu records; keep the original public navigation if the DB/table is unavailable. */
function madokmukto_site_menu_items(string $location): array
{
    $defaults = [
        'header' => [
            ['label_bn'=>'হোম','label_en'=>'Home','href'=>'#home','sort_order'=>10,'is_cta'=>0],
            ['label_bn'=>'আমাদের সম্পর্কে','label_en'=>'About','href'=>'#about','sort_order'=>20,'is_cta'=>0],
            ['label_bn'=>'কার্যক্রম','label_en'=>'Our Work','href'=>'#work','sort_order'=>30,'is_cta'=>0],
            ['label_bn'=>'সংবাদ','label_en'=>'News','href'=>'#news','sort_order'=>40,'is_cta'=>0],
            ['label_bn'=>'নোটিশ','label_en'=>'Notices','href'=>'notices.php','sort_order'=>45,'is_cta'=>0],
            ['label_bn'=>'সংগঠন','label_en'=>'Organization','href'=>'organization.php','sort_order'=>55,'is_cta'=>0],
            ['label_bn'=>'প্রতিষ্ঠাতা পরিচিতি','label_en'=>'Founder','href'=>'founder.php','sort_order'=>56,'is_cta'=>0],
            ['label_bn'=>'কার্যক্রম','label_en'=>'Activities','href'=>'#activities','sort_order'=>50,'is_cta'=>0],
            ['label_bn'=>'গ্যালারি','label_en'=>'Gallery','href'=>'#gallery','sort_order'=>60,'is_cta'=>0],
            ['label_bn'=>'তথ্য','label_en'=>'Info','href'=>'#pages','sort_order'=>70,'is_cta'=>0],
            ['label_bn'=>'জনকল্যাণ তথ্য','label_en'=>'Community data','href'=>'#community-submit','sort_order'=>80,'is_cta'=>0],
            ['label_bn'=>'যুক্ত হোন','label_en'=>'Join','href'=>'join.php','sort_order'=>90,'is_cta'=>0],
            ['label_bn'=>'সহযোগিতা','label_en'=>'Donate','href'=>'donate.php','sort_order'=>100,'is_cta'=>0],
            ['label_bn'=>'যোগাযোগ','label_en'=>'Contact','href'=>'contact.php','sort_order'=>110,'is_cta'=>1],
        ],
        'footer' => [
            ['label_bn'=>'আমাদের সম্পর্কে','label_en'=>'About','href'=>'#about','sort_order'=>10,'is_cta'=>0],
            ['label_bn'=>'আমাদের কার্যক্রম','label_en'=>'Our Work','href'=>'#work','sort_order'=>20,'is_cta'=>0],
            ['label_bn'=>'সংবাদ','label_en'=>'News','href'=>'#news','sort_order'=>30,'is_cta'=>0],
            ['label_bn'=>'নোটিশ','label_en'=>'Notices','href'=>'notices.php','sort_order'=>35,'is_cta'=>0],
            ['label_bn'=>'সংগঠন','label_en'=>'Organization','href'=>'organization.php','sort_order'=>45,'is_cta'=>0],
            ['label_bn'=>'প্রতিষ্ঠাতা পরিচিতি','label_en'=>'Founder','href'=>'founder.php','sort_order'=>46,'is_cta'=>0],
            ['label_bn'=>'কার্যক্রম','label_en'=>'Activities','href'=>'#activities','sort_order'=>40,'is_cta'=>0],
            ['label_bn'=>'সাধারণ জিজ্ঞাসা','label_en'=>'FAQs','href'=>'#faq','sort_order'=>50,'is_cta'=>0],
            ['label_bn'=>'গোপনীয়তা নীতি','label_en'=>'Privacy policy','href'=>'privacy.php','sort_order'=>60,'is_cta'=>0],
            ['label_bn'=>'ব্যবহারের শর্তাবলি','label_en'=>'Terms of use','href'=>'terms.php','sort_order'=>70,'is_cta'=>0],
        ],
    ];
    if (!isset($defaults[$location])) return [];
    $filterVisibleSections = static function (array $items): array {
        return array_values(array_filter($items, static function (array $item): bool {
            $href = (string) ($item['href'] ?? '');
            if (preg_match('/^#([A-Za-z][A-Za-z0-9_-]*)$/', $href, $match)
                && function_exists('madokmukto_homepage_section_visible')) {
                $sectionKey = $match[1] === 'home' ? 'hero' : $match[1];
                return madokmukto_homepage_section_visible($sectionKey);
            }
            return true;
        }));
    };
    try {
        $pdo = require __DIR__ . '/db.php';
        $stmt = $pdo->prepare('SELECT label_bn,label_en,href,sort_order,is_cta FROM site_menu_items WHERE menu_location = ? AND is_active = 1 ORDER BY sort_order ASC,id ASC');
        $stmt->execute([$location]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($items) {
            $hasNoticesLink = false;
            foreach ($items as $item) {
                if ((string)($item['href'] ?? '') === 'notices.php') { $hasNoticesLink = true; break; }
            }
            if (!$hasNoticesLink) {
                $items[] = [
                    'label_bn' => 'নোটিশ', 'label_en' => 'Notices',
                    'href' => 'notices.php', 'sort_order' => $location === 'header' ? 45 : 35, 'is_cta' => 0,
                ];
            }
            $hasOrganizationLink = false;
            foreach ($items as $item) {
                if ((string)($item['href'] ?? '') === 'organization.php') { $hasOrganizationLink = true; break; }
            }
            if (!$hasOrganizationLink) {
                $items[] = [
                    'label_bn' => 'সংগঠন', 'label_en' => 'Organization',
                    'href' => 'organization.php', 'sort_order' => $location === 'header' ? 55 : 45, 'is_cta' => 0,
                ];
            }
            $hasFounderLink = false;
            foreach ($items as $item) {
                if ((string)($item['href'] ?? '') === 'founder.php') { $hasFounderLink = true; break; }
            }
            if (!$hasFounderLink) {
                $items[] = [
                    'label_bn' => 'প্রতিষ্ঠাতা পরিচিতি', 'label_en' => 'Founder',
                    'href' => 'founder.php', 'sort_order' => $location === 'header' ? 56 : 46, 'is_cta' => 0,
                ];
            }
            usort($items, static function (array $a, array $b): int {
                return ((int)($a['sort_order'] ?? 0)) <=> ((int)($b['sort_order'] ?? 0));
            });
            return $filterVisibleSections($items);
        }
    } catch (Throwable $error) {
        error_log('Public menu unavailable; original menu fallback retained: ' . $error->getMessage());
    }
    return $filterVisibleSections($defaults[$location]);
}
