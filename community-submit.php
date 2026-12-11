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
try {
    $pdo = require __DIR__ . '/includes/db.php';
    $localityId = (int)($_POST['locality_id'] ?? 0);
    if ($localityId > 0) {
        $check = $pdo->prepare("SELECT l.id,l.locality_type,l.parent_id,l.is_active,p.locality_type AS parent_type,p.parent_id AS grandparent_id,g.locality_type AS grandparent_type FROM community_localities l LEFT JOIN community_localities p ON p.id=l.parent_id LEFT JOIN community_localities g ON g.id=p.parent_id WHERE l.id=? LIMIT 1");
        $check->execute([$localityId]);
        $place = $check->fetch(PDO::FETCH_ASSOC);
        $valid = false;
        if ($place && (int)$place['is_active'] === 1) {
            $type = (string)$place['locality_type'];
            $parentType = (string)($place['parent_type'] ?? '');
            $grandparentType = (string)($place['grandparent_type'] ?? '');
            if (in_array($type, ['union','municipality'], true) && $place['parent_id'] === null) $valid = true;
            if ($type === 'ward' && in_array($parentType, ['union','municipality'], true)) $valid = true;
            if ($type === 'village' && (in_array($parentType, ['union','municipality'], true) || ($parentType === 'ward' && in_array($grandparentType, ['union','municipality'], true)))) $valid = true;
            if ($type === 'neighbourhood' && in_array($parentType, ['ward','municipality'], true)) $valid = true;
        }
        if (!$valid) pc_fail('নির্বাচিত এলাকার প্রশাসনিক সম্পর্ক সঠিক নয়। আবার এলাকা নির্বাচন করুন।');
    }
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
        $q = $pdo->prepare("INSERT INTO household_support_cases(case_ref,locality_id,household_contact_name,household_contact_phone,address_details,household_size,support_categories,priority,verification_status,consent_data,consent_public_stats,notes_private,collected_by) VALUES(?,?,?,?,?,?,?,'normal','pending',?,?,NULL,NULL)");
        $q->execute([$caseRef, $localityId ?: null, $name, $phone ?: null, $address ?: null, (int)$size, implode(',', $categories), 1, isset($_POST['consent_public_stats']) ? 1 : 0]);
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
        $q = $pdo->prepare("INSERT INTO development_issues(issue_ref,locality_id,title_bn,issue_category,description,location_details,latitude,longitude,priority,status,public_summary,reported_by) VALUES(?,?,?,?,?,?,?,?,?,'reported',?,NULL)");
        $q->execute([$issueRef, $localityId ?: null, $title, $category, $description, $location ?: null, $latitude !== '' ? $latitude : null, $longitude !== '' ? $longitude : null, $priority, isset($_POST['public_summary']) ? 1 : 0]);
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
