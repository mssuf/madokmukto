<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
function pc_e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function pc_fail(string $message) {
    $_SESSION['community_form_error'] = $message;
    header('Location: /#community-submit');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
$token = (string)($_POST['csrf'] ?? '');
if (empty($_SESSION['community_csrf']) || !hash_equals((string)$_SESSION['community_csrf'], $token)) pc_fail('সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
if (trim((string)($_POST['website'] ?? '')) !== '') pc_fail('অনুরোধটি গ্রহণ করা যায়নি।');
$now = time();
if (!empty($_SESSION['community_last_submit']) && $now - (int)$_SESSION['community_last_submit'] < 25) pc_fail('নিরাপত্তার জন্য অল্প সময় বিরতি দিয়ে আবার জমা দিন।');
$action = (string)($_POST['form_type'] ?? '');
if (!in_array($action, ['household', 'issue'], true)) pc_fail('ফরমের ধরন সঠিক নয়।');
try {
    $pdo = require __DIR__ . '/includes/db.php';
    require_once __DIR__ . '/includes/public_rate_limit.php';
    $rateAction = $action === 'household' ? 'community_household' : 'community_issue';
    if (!public_rate_limit_allow($pdo, $rateAction, 15, 900)) pc_fail('নিরাপত্তার জন্য অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।');
    $localityId = (int)($_POST['locality_id'] ?? 0);
    $rootId = (int)($_POST['root_id'] ?? 0);
    $wardId = (int)($_POST['ward_id'] ?? 0);
    if ($localityId < 1 || $rootId < 1 || $wardId < 1) pc_fail('ইউনিয়ন/পৌরসভা, গ্রাম/মৌজা/মহল্লা ও ওয়ার্ড নম্বর—তিনটিই নির্বাচন করুন।');
    $rootCheck = $pdo->prepare("SELECT l.id,l.parent_id,l.locality_type,p.locality_type AS parent_type,g.locality_type AS grand_type,h.locality_type AS great_type FROM community_localities l LEFT JOIN community_localities p ON p.id=l.parent_id LEFT JOIN community_localities g ON g.id=p.parent_id LEFT JOIN community_localities h ON h.id=g.parent_id WHERE l.id=? AND l.is_active=1");
    $rootCheck->execute([$rootId]);
    $rootRow = $rootCheck->fetch(PDO::FETCH_ASSOC);
    if (!$rootRow || !in_array((string)$rootRow['locality_type'], ['union','municipality','city_corporation','thana','metropolitan_thana'], true)) pc_fail('নির্বাচিত প্রশাসনিক এলাকার তথ্য সঠিক নয়।');
    $rootType = (string)$rootRow['locality_type'];
    if ($rootRow['parent_id'] !== null) {
        $validParentChain = $rootType === 'union'
            ? ($rootRow['parent_type'] === 'upazila' && $rootRow['grand_type'] === 'district' && $rootRow['great_type'] === 'division')
            : ($rootType === 'municipality'
                ? (($rootRow['parent_type'] === 'upazila' && $rootRow['grand_type'] === 'district' && $rootRow['great_type'] === 'division')
                    || ($rootRow['parent_type'] === 'district' && $rootRow['grand_type'] === 'division'))
                : ($rootRow['parent_type'] === 'district' && $rootRow['grand_type'] === 'division'));
        if ($rootType === 'metropolitan_thana') {
            $validParentChain = $rootRow['parent_type'] === 'city_corporation' && $rootRow['grand_type'] === 'district' && $rootRow['great_type'] === 'division';
        }
        if (!$validParentChain) pc_fail('নির্বাচিত এলাকার প্রশাসনিক অভিভাবক-সম্পর্ক যাচাই করা যায়নি।');
    } elseif (in_array($rootType, ['city_corporation','thana','metropolitan_thana'], true)) {
        pc_fail('নির্বাচিত এলাকার জেলা-সম্পর্ক অনুপস্থিত; প্রশাসকের যাচাই প্রয়োজন।');
    }
    $ancestorCheck = $pdo->prepare("SELECT parent_id FROM community_localities WHERE id=? AND is_active=1");
    $wardCheck = $pdo->prepare("SELECT id,parent_id FROM community_localities WHERE id=? AND locality_type='ward' AND is_active=1");
    $wardCheck->execute([$wardId]);
    $wardRow = $wardCheck->fetch(PDO::FETCH_ASSOC);
    $wardAncestorId = (int)($wardRow['parent_id'] ?? 0);
    $wardBelongsToRoot = false;
    $wardSeen = [];
    for ($depth = 0; $depth < 12 && $wardAncestorId > 0; $depth++) {
        if (isset($wardSeen[$wardAncestorId])) break;
        $wardSeen[$wardAncestorId] = true;
        if ($wardAncestorId === $rootId) { $wardBelongsToRoot = true; break; }
        $ancestorCheck->execute([$wardAncestorId]);
        $ancestorParent = $ancestorCheck->fetchColumn();
        if ($ancestorParent === false || $ancestorParent === null) break;
        $wardAncestorId = (int)$ancestorParent;
    }
    if (!$wardRow || !$wardBelongsToRoot) pc_fail('নির্বাচিত ওয়ার্ডটি এই প্রশাসনিক এলাকার অন্তর্ভুক্ত নয়।');
    $placeCheck = $pdo->prepare("SELECT id,parent_id,locality_type FROM community_localities WHERE id=? AND is_active=1");
    $placeCheck->execute([$localityId]);
    $placeRow = $placeCheck->fetch(PDO::FETCH_ASSOC);
    if (!$placeRow || !in_array((string)$placeRow['locality_type'], ['village','mouza','neighbourhood'], true)) pc_fail('গ্রাম/মৌজা/মহল্লার নির্বাচন সঠিক নয়।');
    $ancestorId = (int)($placeRow['parent_id'] ?? 0);
    $belongsToRoot = false;
    $placeSeen = [];
    for ($depth = 0; $depth < 12 && $ancestorId > 0; $depth++) {
        if (isset($placeSeen[$ancestorId])) break;
        $placeSeen[$ancestorId] = true;
        if ($ancestorId === $rootId) { $belongsToRoot = true; break; }
        $ancestorCheck->execute([$ancestorId]);
        $ancestorParent = $ancestorCheck->fetchColumn();
        if ($ancestorParent === false || $ancestorParent === null) break;
        $ancestorId = (int)$ancestorParent;
    }
    if (!$belongsToRoot) pc_fail('নির্বাচিত গ্রাম/মৌজা/মহল্লা এই প্রশাসনিক এলাকার অন্তর্ভুক্ত নয়।');
    $ref = static function(string $prefix): string { return $prefix . '-' . strtoupper(bin2hex(random_bytes(5))); };
    if ($action === 'household') {
        $name = trim((string)($_POST['contact_name'] ?? ''));
        $phone = trim((string)($_POST['contact_phone'] ?? ''));
        $size = filter_var($_POST['household_size'] ?? 1, FILTER_VALIDATE_INT);
        $categories = $_POST['categories'] ?? [];
        if (!is_array($categories)) $categories = [];
        $allowed = ['extreme_poverty','poverty','elderly','widow','disability','orphan','education','medical','food','housing','disaster','other'];
        $categories = array_values(array_intersect($allowed, $categories));
        if ($name === '' || mb_strlen($name) > 180 || ($phone !== '' && !preg_match('/^[0-9+() -]{7,30}$/', $phone)) || $size === false || $size < 1 || $size > 50 || !$categories) pc_fail('নাম, পরিবারের সদস্যসংখ্যা ও অন্তত একটি সহায়তার প্রয়োজন সঠিকভাবে দিন।');
        if (!isset($_POST['consent_data'])) pc_fail('তথ্য সংগ্রহের সম্মতি নিশ্চিত করতে হবে।');
        $address = trim((string)($_POST['address_details'] ?? ''));
        if (mb_strlen($address) > 500) pc_fail('ঠিকানার বিবরণ ৫০০ অক্ষরের মধ্যে রাখুন।');
        $caseRef = $ref('HH');
        $q = $pdo->prepare("INSERT INTO household_support_cases(case_ref,locality_id,ward_id,household_contact_name,household_contact_phone,address_details,household_size,support_categories,priority,verification_status,consent_data,consent_public_stats,notes_private,collected_by) VALUES(?,?,?,?,?,?,?,?,'normal','pending',?,?,NULL,NULL)");
        $q->execute([$caseRef, $localityId, $wardId, $name, $phone ?: null, $address ?: null, (int)$size, implode(',', $categories), 1, isset($_POST['consent_public_stats']) ? 1 : 0]);
        $reference = $caseRef;
        $_SESSION['community_form_success'] = 'আপনার তথ্য গ্রহণ করা হয়েছে। যাচাই শেষে প্রয়োজনীয় সহযোগিতার বিষয়ে যোগাযোগ করা হবে। রেফারেন্স: ' . $reference;
    } elseif ($action === 'issue') {
        $title = trim((string)($_POST['title_bn'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $category = (string)($_POST['issue_category'] ?? 'other');
        $priority = (string)($_POST['priority'] ?? 'normal');
        $location = trim((string)($_POST['location_details'] ?? ''));
        $allowedCategories = ['road','bridge','culvert','drainage','water','sanitation','education','health','electricity','playground','river_erosion','disaster','other'];
        if ($title === '' || mb_strlen($title) > 220 || $description === '' || mb_strlen($description) > 10000 || !in_array($category, $allowedCategories, true) || !in_array($priority, ['low','normal','high','urgent'], true) || mb_strlen($location) > 500) pc_fail('সমস্যার শিরোনাম, ধরন ও বিবরণ সঠিকভাবে দিন।');
        $latitude = trim((string)($_POST['latitude'] ?? ''));
        $longitude = trim((string)($_POST['longitude'] ?? ''));
        if (($latitude !== '' && (!is_numeric($latitude) || (float)$latitude < -90 || (float)$latitude > 90)) || ($longitude !== '' && (!is_numeric($longitude) || (float)$longitude < -180 || (float)$longitude > 180)) || (($latitude === '') !== ($longitude === ''))) pc_fail('অবস্থানাঙ্ক সঠিকভাবে দিন; Latitude ও Longitude দুটিই দিতে হবে।');
        $issueRef = $ref('DI');
        $q = $pdo->prepare("INSERT INTO development_issues(issue_ref,locality_id,ward_id,title_bn,issue_category,description,location_details,latitude,longitude,priority,status,public_summary,reported_by) VALUES(?,?,?,?,?,?,?,?,?,?,'reported',?,NULL)");
        $q->execute([$issueRef, $localityId, $wardId, $title, $category, $description, $location ?: null, $latitude !== '' ? $latitude : null, $longitude !== '' ? $longitude : null, $priority, isset($_POST['public_summary']) ? 1 : 0]);
        $reference = $issueRef;
        $_SESSION['community_form_success'] = 'আপনার এলাকার সমস্যার তথ্য গ্রহণ করা হয়েছে। যাচাই শেষে অগ্রগতি হালনাগাদ করা হবে। রেফারেন্স: ' . $reference;
    } else {
        pc_fail('ফরমের ধরন সঠিক নয়।');
    }
    $_SESSION['community_last_submit'] = $now;
    header('Location: /#community-submit');
    exit;
} catch (Throwable $e) {
    error_log('Public community submission failed: ' . $e->getMessage());
    pc_fail('এই মুহূর্তে তথ্য সংরক্ষণ করা যাচ্ছে না। অনুগ্রহ করে পরে আবার চেষ্টা করুন।');
}
