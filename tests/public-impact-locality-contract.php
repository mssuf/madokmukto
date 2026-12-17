<?php
declare(strict_types=1);
$source=file_get_contents(__DIR__.'/../includes/public_sections.php');
if(!is_string($source))throw new RuntimeException('Cannot read public sections.');
$required=[
 'household count is scoped to active registered locality' => "EXISTS (SELECT 1 FROM community_localities l WHERE l.id=h.locality_id AND l.is_active=1)",
 'issue count is scoped to active registered locality' => "EXISTS (SELECT 1 FROM community_localities l WHERE l.id=d.locality_id AND l.is_active=1)",
 'public household count preserves verification and consent' => "h.verification_status='verified' AND h.consent_data=1 AND h.consent_public_stats=1",
 'public issue count preserves public summary and status' => "d.public_summary=1 AND d.status IN ('verified','submitted','in_progress')",
];
foreach($required as $label=>$needle)if(strpos($source,$needle)===false)throw new RuntimeException('Missing impact aggregate contract: '.$label);
if(substr_count($source,"EXISTS (SELECT 1 FROM community_localities l WHERE l.id=h.locality_id AND l.is_active=1)")<3)throw new RuntimeException('All household-derived aggregates must exclude NULL/inactive locality records.');
echo "PASS: nationwide community impact aggregates exclude unlocated and inactive-locality records.\n";
