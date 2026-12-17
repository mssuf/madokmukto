<?php
declare(strict_types=1);
$source=file_get_contents(__DIR__.'/../includes/public_sections.php');
if(!is_string($source))throw new RuntimeException('Could not read public sections source.');
$checks=[
 'project campaign selection' => "WHERE campaign_type='project' AND status='active'",
 'separate fund selection' => "WHERE campaign_type='fund' AND status='active'",
 'fund cards use independent records' => 'foreach($publicFunds as $campaign)',
 'active date window' => '(starts_on IS NULL OR starts_on<=CURDATE())',
 'featured-first ordering' => 'ORDER BY is_featured DESC,sort_order ASC,id DESC LIMIT 6',
 'registered homepage visibility gate' => "madokmukto_homepage_section_visible('funds')",
 'escaped campaign title' => 'e($pickPublic',
 'escaped campaign description' => 'e($campaignDescription)',
 'donation purpose slug encoding' => "rawurlencode('campaign-'.(string)$campaign['slug'])",
 'target amount display' => "number_format((float)$campaign['target_amount'],0)",
 'responsive campaign cards' => '@media(max-width:560px){.public-campaign-grid{grid-template-columns:1fr}',
];
foreach($checks as $label=>$needle)if(strpos($source,$needle)===false)throw new RuntimeException('Missing public campaign contract: '.$label);
echo "PASS: distinct project/fund rendering, escaping, visibility and responsive contracts.\n";
