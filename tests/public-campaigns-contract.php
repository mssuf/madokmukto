<?php
declare(strict_types=1);

$source = file_get_contents(__DIR__ . '/../includes/public_sections.php');
if (!is_string($source)) {
    throw new RuntimeException('Could not read public sections source.');
}
$checks = [
    'fund-only campaign selection' => "WHERE campaign_type='fund' AND status='active'",
    'active date window' => "(starts_on IS NULL OR starts_on<=CURDATE())",
    'featured-first ordering' => 'ORDER BY is_featured DESC,sort_order ASC,id DESC LIMIT 6',
    'homepage visibility gate' => "madokmukto_homepage_section_visible('campaigns')",
    'escaped campaign title' => "e($pickPublic($campaign,'title_bn','title_en',$lang))",
    'escaped campaign description' => "e($campaignDescription)",
    'donation purpose slug encoding' => "rawurlencode('campaign-'.(string)$campaign['slug'])",
    'target amount display' => "number_format((float)$campaign['target_amount'],0)",
    'responsive campaign cards' => '@media(max-width:560px){.public-campaign-grid{grid-template-columns:1fr}',
];
foreach ($checks as $label => $needle) {
    if (strpos($source, $needle) === false) {
        throw new RuntimeException('Missing public campaign contract: ' . $label);
    }
}
echo "PASS: public homepage campaign rendering, escaping, visibility and responsive contracts\n";
