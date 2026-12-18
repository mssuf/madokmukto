<?php
declare(strict_types=1);

/**
 * Community Data preservation/security contract.
 * Source-level guard only: authenticated MySQL HTTP acceptance is still required.
 */
$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $content = file_get_contents($root . '/' . $path);
    if (!is_string($content)) {
        fwrite(STDERR, "FAIL: missing source file: {$path}\n");
        exit(1);
    }
    return $content;
};
$assert = static function (string $source, string $needle, string $label) {
    if (strpos($source, $needle) === false) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
};
$route = $read('admin/community-data.php');
if (strpos($route, 'function cd_validate_locality_parent(PDO $pdo,string $type,int $parentId):void') !== false) {
    fwrite(STDERR, "FAIL: locality validator must remain compatible with PHP 7.0 (no void return type).\n");
    exit(1);
}
$adminLocality = $route;
$auth = $read('includes/admin_auth.php');
$publicSections = $read('includes/public_sections.php');
$localityOptions = $read('locality-options.php');
$publicSubmit = $read('community-submit.php');
$evidence = $read('includes/private_evidence.php');
$base = $read('database/migrations/007_community_welfare.sql');
$locality = $read('database/migrations/010_locality_provenance.sql');

$checks = [
    [$publicSections, "['upazila','thana','metropolitan_thana','city_corporation','municipality']", 'public locality picker loads all district-level administrative types'],
    [$publicSections, "['city_corporation','municipality','thana','metropolitan_thana'].indexOf(selected.type)!==-1", 'public locality picker recognizes city corporations and thana as selectable administrative roots'],
    [$publicSections, "select.required=false;select.disabled=true", 'legacy locality fallback disables hidden required cascade controls'],
    [$localityOptions, "'district','upazila','thana','metropolitan_thana','city_corporation','municipality','union'", 'lazy locality API orders and returns thana, metropolitan thana and city corporation administrative records'],
    [$localityOptions, "r.locality_type='union' AND p.locality_type='ward' AND l.locality_type IN ('mouza','village')", 'place API permits only a typed union-to-ward-to-place path'],
    [$localityOptions, "r.locality_type IN ('municipality','city_corporation','thana','metropolitan_thana') AND l.locality_type IN ('ward','neighbourhood')", 'place API restricts urban direct children to wards or neighbourhoods'],
    [$localityOptions, "g.parent_id=r.id AND r.locality_type='union' AND g.locality_type='ward'", 'place API validates the complete rural ward-to-mouza-to-village path'],
    [$localityOptions, 'SELECT DISTINCT l.id,l.parent_id,l.sort_order,l.name_bn', 'place API keeps DISTINCT ordering columns in the projection for MySQL 8 compatibility'],
    [$route, 'if(isset($seen[$currentId]))', 'Admin locality parent validation rejects ancestor cycles'],
    [$route, '$allowedAncestors=$parents[$current[\'locality_type\']]??null;', 'Admin locality parent validation checks every typed ancestor edge'],
    [$route, 'in_array($current[\'locality_type\'],[\'division\',\'union\',\'municipality\'],true)', 'Admin locality ancestry permits only documented root types including legacy roots'],
    [$route, 'অনুমোদিত গভীরতার চেয়ে বেশি', 'Admin locality parent validation fails closed on excessive ancestry depth'],
    [$adminLocality, "'mouza'=>['union','ward']", 'Admin locality hierarchy keeps mouza as a distinct geographic type'],
    [$adminLocality, "option value=\"mouza\">মৌজা", 'Admin locality form can register mouza records'],
    [$publicSections, "item.type==='mouza'", 'public locality picker includes mouza as a distinct place type'],
    [$publicSubmit, "['village','mouza','neighbourhood']", 'public submissions accept village, mouza and mahalla as distinct types'],
    [$base, "'union','ward','mouza','village'", 'base locality schema includes a distinct mouza type'],
    [$publicSections, "['union','municipality']", 'public locality picker loads union and municipality children under upazilas'],
    [$publicSubmit, "['union','municipality','city_corporation','thana','metropolitan_thana']", 'public submission accepts all supported nationwide administrative roots'],
    [$publicSubmit, 'if ($ancestorId === $rootId) { $belongsToRoot = true; break; }', 'nested locality validation walks ancestors to the selected administrative root'],
    [$publicSubmit, "parent_type'] === 'upazila' && \$rootRow['grand_type'] === 'district' && \$rootRow['great_type'] === 'division'", 'parented union/municipality roots require valid administrative ancestry'],
    [$publicSubmit, "\$rootRow['parent_type'] === 'district' && \$rootRow['grand_type'] === 'division'", 'city corporation requires district and division ancestry'],
    [$route, "admin_require_permission(\$user, 'community.view')", 'authenticated Community view gate'],
    [$route, "admin_role_can((string) \$user['role'], 'community.manage')", 'separate Community management permission'],
    [$route, "admin_role_can((string) \$user['role'], 'community.verify')", 'separate Community verification permission'],
    [$route, 'if(!admin_verify_csrf())', 'POST requests require CSRF validation'],
    [$route, 'if(!$consent)', 'household collection requires explicit data consent'],
    [$route, 'consent_public_stats', 'public aggregate consent is stored separately'],
    [$route, "verification_status='verified' AND consent_data=1", 'support records require verified consent'],
    [$route, "WHERE h.verification_status='verified' AND h.consent_data=1", 'aggregate reports exclude unverified/non-consenting households'],
    [$route, "\$canViewSensitive?'h.household_contact_name':'NULL'", 'sensitive contact name is selected only for authorized roles'],
    [$route, "\$canViewSensitive?'h.household_contact_phone':'NULL'", 'sensitive contact phone is selected only for authorized roles'],
    [$route, 'AS household_contact_name', 'role-aware contact name projection is applied to household query'],
    [$route, 'AS household_contact_phone', 'role-aware contact phone projection is applied to household query'],
    [$route, "SELECT verification_status FROM household_support_cases WHERE id=? FOR UPDATE", 'household verification is serialized with a row lock'],
    [$route, 'household_verification_history', 'household verification decisions are historized'],
    [$route, 'development_issue_status_history', 'development issue status transitions are historized'],
    [$route, 'development_issue_progress_updates', 'department progress updates are stored separately'],
    [$route, 'development_issue_inspections', 'field inspection reports are persisted'],
    [$route, 'community_support_status_history', 'support status transitions are historized'],
    [$route, 'SELECT id FROM community_support_records WHERE household_case_id=? AND support_source=? AND support_program=? AND support_type <=> ? AND applied_on <=> ? LIMIT 1', 'duplicate support applications are checked with null-safe matching'],
    [$route, 'admin_audit_required(', 'mutations require audit events'],
    [$route, '$pdo->rollBack()', 'failed multi-step mutations roll back'],
    [$route, 'cd_validate_location($pdo,$locality,$ward)', 'household and issue records validate locality/ward relationships'],
    [$route, 'function cd_e($v):string{return admin_escape((string)($v??\'\'));}', 'output is escaped through the shared Admin escape helper'],
    [$evidence, 'strpos($candidate, $doc)', 'private evidence storage is rejected inside document root'],
    [$evidence, '5 * 1024 * 1024', 'evidence upload has a 5 MB cap'],
    [$evidence, 'new finfo(FILEINFO_MIME_TYPE)', 'evidence upload MIME is detected from file contents'],
    [$evidence, "hash_file('sha256'", 'evidence file SHA-256 is recorded'],
    [$base, 'CREATE TABLE IF NOT EXISTS community_localities', 'locality schema exists'],
    [$base, 'CREATE TABLE IF NOT EXISTS household_support_cases', 'household case schema exists'],
    [$base, 'CREATE TABLE IF NOT EXISTS community_support_records', 'support record schema exists'],
    [$base, 'CREATE TABLE IF NOT EXISTS development_issues', 'development issue schema exists'],
    [$locality, 'relationship_status', 'locality provenance keeps relationship verification explicit'],
    [$locality, "l.relationship_status = CASE", 'migration preserves curated provenance while filling only pending metadata'],

    [$localityOptions, 'function locality_page_args(): array', 'locality API validates bounded page and page-size inputs'],
    [$localityOptions, 'function locality_page_payload(array $items, int $page, int $perPage): array', 'locality API returns stable pagination metadata'],
    [$localityOptions, "'next_page'", 'locality API exposes the next page only when more records exist'],
    [$localityOptions, 'OFFSET ', 'locality API applies validated offsets to bounded pages'],
    [$route, 'id="cd-locality-search"', 'Admin household form provides a searchable locality field'],
    [$route, 'id="cd-locality-root"', 'Admin household form selects an administrative root'],
    [$route, 'id="cd-locality-place"', 'Admin household form loads place descendants lazily'],
    [$route, 'id="cd-locality-ward"', 'Admin household form loads ward choices for the selected root'],
    [$route, "fetchAll('../locality-options.php?mode=roots&q='+encodeURIComponent(q))", 'Admin locality picker uses the shared paginated locality API'],
    [$route, "fetchAll('../locality-options.php?mode=places&parent_id='+encodeURIComponent(id))", 'Admin locality picker fetches place and ward descendants lazily'],
    [$route, "['union','municipality','city_corporation','thana','metropolitan_thana']", 'Admin locality root resolution includes thana and metropolitan thana'],
    [$route, "'ward'=>['union','municipality','city_corporation','thana','metropolitan_thana']", 'Admin ward parent validation supports documented urban roots'],
    [$route, "'neighbourhood'=>['municipality','city_corporation','thana','metropolitan_thana','ward']", 'Admin neighbourhood parent validation supports documented urban roots'],
];
foreach ($checks as $check) {
    $assert($check[0], $check[1], $check[2]);
}
$wardAncestorQuery = strpos($publicSubmit, '$ancestorCheck = $pdo->prepare("SELECT parent_id FROM community_localities WHERE id=? AND is_active=1");');
$wardAncestorLoop = strpos($publicSubmit, 'for ($depth = 0; $depth < 12 && $wardAncestorId > 0; $depth++)');
if ($wardAncestorQuery === false || $wardAncestorLoop === false || $wardAncestorQuery > $wardAncestorLoop) {
    fwrite(STDERR, "FAIL: ward ancestor query must be prepared before nested ward validation.\\n");
    exit(1);
}

$requiredMigrations = [
    '013_development_issue_status_history.sql' => ['development_issue_status_history'],
    '014_development_issue_progress_updates.sql' => ['development_issue_progress_updates'],
    '015_development_issue_inspections.sql' => ['development_issue_inspections'],
    '016_development_issue_evidence.sql' => ['development_issue_evidence'],
    '017_household_verification_history.sql' => ['household_verification_history'],
    '018_community_support_status_history.sql' => ['community_support_status_history'],
];
foreach ($requiredMigrations as $file => $tables) {
    $sql = $read('database/migrations/' . $file);
    foreach ($tables as $table) {
        $assert($sql, 'CREATE TABLE IF NOT EXISTS ' . $table, $file . ' creates ' . $table);
    }
}

echo 'PASS: ' . count($checks) . ' Community Data source/security contracts and '
    . count($requiredMigrations) . " history/evidence migrations verified.\n";
echo "NOTE: This source contract does not replace authenticated MySQL HTTP, role-denial, upload, or browser acceptance.\n";
