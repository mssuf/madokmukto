<?php
declare(strict_types=1);

/**
 * CLI-only source adapter and import preview builder.
 *
 * Input: UTF-8 JSONL, one canonical location entity per line.
 * Supported keys: key, kind, name.bn/name.en, relations.*, sourceRefs.
 * This script NEVER writes to community_localities.
 * Source relation parsing is delegated to includes/locality-import-adapter.php.
 *
 * Usage:
 * php scripts/locality-import-preview.php --file=/private/source.jsonl
 *   --publisher="Bangladesh Bureau of Statistics" --dataset="PHC 2022 villages"
 *   --version="2026.08.04" --url="https://publisher.example/dataset"
 *   --license=review_required --actor=1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/includes/locality-import-adapter.php';
require_once dirname(__DIR__) . '/includes/bbs-geocode.php';

$options = getopt('', ['file:', 'publisher:', 'dataset:', 'version:', 'url:', 'license::', 'actor:']);
$required = ['file', 'publisher', 'dataset', 'version', 'url', 'actor'];
foreach ($required as $key) {
    if (!isset($options[$key]) || trim((string) $options[$key]) === '') {
        fwrite(STDERR, "Missing required option --{$key}\n");
        exit(2);
    }
}

$file = (string) $options['file'];
if (!is_file($file) || !is_readable($file) || is_link($file)) {
    fwrite(STDERR, "Input must be a readable regular file, not a symlink.\n");
    exit(2);
}
$publisher = trim((string) $options['publisher']);
$dataset = trim((string) $options['dataset']);
$version = trim((string) $options['version']);
$sourceUrl = trim((string) $options['url']);
$license = isset($options['license']) ? (string) $options['license'] : 'review_required';
$actor = (int) $options['actor'];
$allowedLicenses = ['unknown', 'review_required', 'internal_preview_only', 'redistribution_approved', 'restricted'];
if (!in_array($license, $allowedLicenses, true) || $actor < 1
    || strlen($publisher) > 180 || strlen($dataset) > 180 || strlen($version) > 40 || strlen($sourceUrl) > 500
    || !preg_match('#^https://#i', $sourceUrl)) {
    fwrite(STDERR, "Publisher metadata, HTTPS source URL, license status or actor is invalid.\n");
    exit(2);
}

$sha256 = hash_file('sha256', $file);
if (!is_string($sha256)) {
    fwrite(STDERR, "Unable to calculate input checksum.\n");
    exit(2);
}

$pdo = require dirname(__DIR__) . '/includes/db.php';
$actorCheck = $pdo->prepare("SELECT id FROM admin_users WHERE id=? AND role='super_admin' AND status='active' LIMIT 1");
$actorCheck->execute([$actor]);
if (!$actorCheck->fetchColumn()) {
    fwrite(STDERR, "Actor must be an active Super Admin account.\\n");
    exit(2);
}
$batch = $pdo->prepare("INSERT INTO locality_import_batches
(source_publisher,source_dataset,dataset_version,source_url,license_status,file_sha256,status,created_by)
VALUES(?,?,?,?,?,?,'preview',?)");
$batch->execute([$publisher, $dataset, $version, $sourceUrl, $license, $sha256, $actor]);
$batchId = (int) $pdo->lastInsertId();

$typeMap = [
    'division' => 'division',
    'zilla' => 'district',
    'district' => 'district',
    'upazila' => 'upazila',
    'thana' => 'thana',
    'metropolitan-thana' => 'metropolitan_thana',
    'metropolitan_thana' => 'metropolitan_thana',
    'city-corporation' => 'city_corporation',
    'city_corporation' => 'city_corporation',
    'municipality' => 'municipality',
    'paurashava' => 'municipality',
    'union' => 'union',
    'ward' => 'ward',
    'mouza' => 'mouza',
    'mauza' => 'mouza',
    'village' => 'village',
    'mahalla' => 'neighbourhood',
    'neighbourhood' => 'neighbourhood',
];
$allowedParents = [
    'division' => [],
    'district' => ['division'],
    'upazila' => ['district'],
    'thana' => ['district'],
    'metropolitan_thana' => ['district'],
    'city_corporation' => ['district'],
    'municipality' => ['upazila', 'district'],
    'union' => ['upazila'],
    'ward' => ['union', 'municipality', 'city_corporation', 'thana', 'metropolitan_thana'],
    'mouza' => ['union', 'ward'],
    'village' => ['union', 'ward', 'mouza'],
    'neighbourhood' => ['municipality', 'city_corporation', 'thana', 'metropolitan_thana', 'ward', 'mouza'],
];

$insert = $pdo->prepare("INSERT INTO locality_import_candidates
(batch_id,source_record_key,locality_type,name_bn,name_en,source_code,source_code_system,parent_source_key,normalized_name,validation_status,validation_message,raw_payload_json)
VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
$existingKey = $pdo->prepare("SELECT id FROM community_localities WHERE source_publisher=? AND source_record_key=? LIMIT 1");
$markMatched = $pdo->prepare("UPDATE locality_import_candidates SET matched_locality_id=? WHERE batch_id=? AND source_record_key=?");
$lineNumber = 0;
$total = 0;
$valid = 0;
$warnings = 0;
$duplicates = 0;
$invalid = 0;
$handle = fopen($file, 'rb');
if (!$handle) {
    fwrite(STDERR, "Unable to open input file.\n");
    exit(2);
}

try {
    while (($line = fgets($handle)) !== false) {
        $lineNumber++;
        if (trim($line) === '') continue;
        $record = json_decode($line, true);
        if (!is_array($record) || json_last_error() !== JSON_ERROR_NONE) {
            $badKey = '__invalid-line-' . $lineNumber;
            $insert->execute([$batchId,$badKey,'unsupported',null,null,null,null,null,$badKey,'invalid','লাইনটি বৈধ JSON নয়।',json_encode(['rawLineBase64'=>base64_encode(substr($line,0,8000))])]);
            $invalid++;
            $total++;
            continue;
        }
        $key = trim((string) ($record['key'] ?? ''));
        $rawKind = strtolower(trim((string) ($record['kind'] ?? $record['entityType'] ?? '')));
        $type = $typeMap[$rawKind] ?? '';
        $name = is_array($record['name'] ?? null) ? $record['name'] : [];
        $nameBn = trim((string) ($name['bn'] ?? ''));
        $nameEn = trim((string) ($name['en'] ?? ''));
        $codeFields = [
            'bbsGeocode' => 'BBS_GEOCODE',
            'bbsCode' => 'BBS_CODE',
            'bgispGeocode' => 'BGISP_GEOCODE',
            'bgispCode' => 'BGISP_CODE',
            'nationalPortalBbsCode' => 'NATIONAL_PORTAL_BBS',
            'communitySeriesBbsCode' => 'BBS_COMMUNITY_SERIES',
            'sourceCode' => 'SOURCE_NATIVE',
        ];
        $code = '';
        $codeSystem = '';
        $rawCodeValue = null;
        foreach ($codeFields as $field => $system) {
            if (array_key_exists($field, $record) && $record[$field] !== null && $record[$field] !== '') {
                $rawCodeValue = $record[$field];
                $code = trim((string) $rawCodeValue);
                $codeSystem = $system;
                break;
            }
        }
        $relations = is_array($record['relations'] ?? null) ? $record['relations'] : [];
        $parentKey = locality_import_parent_key($record, $type);
        $sourceRefs = is_array($record['sourceRefs'] ?? null) ? $record['sourceRefs'] : [];
        $hasSourceRef = count($sourceRefs) > 0;
        $qualityFlags = is_array($record['qualityFlags'] ?? null) ? $record['qualityFlags'] : [];
        $warningReasons = [];
        $message = '';
        $status = 'valid';
        if ($key === '' || strlen($key) > 190 || $type === '' || ($nameBn === '' && $nameEn === '')) {
            $status = 'invalid';
            $message = 'স্থায়ী source key, সমর্থিত locality type এবং অন্তত একটি নাম আবশ্যক।';
        } elseif (locality_import_text_length($nameBn) > 180 || locality_import_text_length($nameEn) > 180 || strlen($code) > 120 || strlen($parentKey) > 190) {
            $status = 'invalid';
            $message = 'নাম, কোড অথবা parent key নির্ধারিত সীমার বাইরে।';
        } else {
            if ($codeSystem === 'BBS_GEOCODE' && $code !== '') {
                if (!is_string($rawCodeValue)) {
                    $warningReasons[] = 'BBS Geocode JSON-এ string হিসেবে দিতে হবে, যাতে শুরুর zero অক্ষত থাকে।';
                }
                $bbsCheck = madokmukto_validate_bbs_geocode($code, $type);
                if (!$bbsCheck['valid']) {
                    $status = 'invalid';
                    $message = $bbsCheck['message'];
                } elseif (!empty($bbsCheck['review'])) {
                    $warningReasons[] = $bbsCheck['message'];
                }
            }
            if (!$hasSourceRef) $warningReasons[] = 'রেকর্ডে sourceRefs নেই; উৎস-প্রমাণ যাচাই প্রয়োজন।';
            if (in_array('low_confidence_name_match', $qualityFlags, true)) $warningReasons[] = 'উৎস Build Report-এ নামের মিল low-confidence হিসেবে চিহ্নিত; BBS নাম ও স্থানীয় নাম হাতে যাচাই প্রয়োজন।';
            if (in_array('legacy_without_bbs_code', $qualityFlags, true)) $warningReasons[] = 'রেকর্ডে BBS code নেই; এটিকে BBS-যাচাইকৃত কোড হিসেবে ব্যবহার করা যাবে না।';
            if ($warningReasons && $status !== 'invalid') {
                $status = 'warning';
                $message = implode(' ', $warningReasons);
            }
        }
        $existingKey->execute([$publisher, $key]);
        $matchedId = $existingKey->fetchColumn();
        if ($matchedId) {
            $status = 'duplicate_existing';
            $message = 'একই publisher/source key ইতিমধ্যে canonical locality-তে আছে।';
        }
        $normalized = $nameBn !== '' ? $nameBn : $nameEn;
        $normalized = preg_replace('/\s+/u', ' ', trim($normalized));
        if (!is_string($normalized) || $normalized === '') $normalized = $key;
        $payload = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($payload)) {
            $status = 'invalid';
            $message = 'JSON payload পুনরায় encode করা যায়নি।';
            $payload = '{}';
        }
        try {
            $insert->execute([
                $batchId, $key !== '' ? $key : 'invalid-line-' . $lineNumber,
                $type !== '' ? $type : 'unsupported', $nameBn !== '' ? $nameBn : null,
                $nameEn !== '' ? $nameEn : null, $code !== '' ? $code : null,
                $codeSystem !== '' ? $codeSystem : null,
                $parentKey !== '' ? $parentKey : null, $normalized,
                $status, $message !== '' ? $message : null, $payload
            ]);
            if ($matchedId) $markMatched->execute([(int) $matchedId,$batchId,$key]);
            $total++;
            if ($status === 'invalid') $invalid++;
            elseif ($status === 'duplicate_existing') $duplicates++;
            elseif ($status === 'warning') $warnings++;
            else $valid++;
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '23000') {
                $dupe = $pdo->prepare("UPDATE locality_import_candidates SET validation_status='duplicate_batch',validation_message='একই batch-এ source key একাধিকবার এসেছে।' WHERE batch_id=? AND source_record_key=?");
                $dupe->execute([$batchId, $key]);
                $duplicates++;
                $total++;
                continue;
            }
            throw $error;
        }
    }
    fclose($handle);

    // Mark records whose parent is absent or has an incompatible locality type.
    $parentCheck = $pdo->prepare("SELECT c.id,c.locality_type,c.parent_source_key,
        COALESCE(p.locality_type,e.locality_type) AS parent_type,
        p.validation_status AS parent_candidate_status
      FROM locality_import_candidates c
      LEFT JOIN locality_import_candidates p ON p.batch_id=c.batch_id AND p.source_record_key=c.parent_source_key
      LEFT JOIN community_localities e ON e.source_publisher=? AND e.source_record_key=c.parent_source_key
      WHERE c.batch_id=? AND c.validation_status IN ('valid','warning') AND c.parent_source_key IS NOT NULL");
    $parentCheck->execute([$publisher,$batchId]);
    $updateCandidate = $pdo->prepare("UPDATE locality_import_candidates SET validation_status='invalid',validation_message=? WHERE id=?");
    while ($row = $parentCheck->fetch(PDO::FETCH_ASSOC)) {
        $expected = $allowedParents[$row['locality_type']] ?? [];
        if (!$row['parent_type'] || !in_array($row['parent_type'], $expected, true) || in_array((string) $row['parent_candidate_status'], ['invalid','duplicate_batch'], true)) {
            $updateCandidate->execute(['Parent record batch-এ নেই অথবা parent type অনুমোদিত নয়; source hierarchy যাচাই প্রয়োজন।', (int) $row['id']]);
        }
    }
    $rootCheck = $pdo->prepare("UPDATE locality_import_candidates SET validation_status='invalid',validation_message='এই locality type-এর জন্য parent key আবশ্যক।'
      WHERE batch_id=? AND locality_type<>'division' AND parent_source_key IS NULL AND validation_status IN ('valid','warning')");
    $rootCheck->execute([$batchId]);

    // Detect exact type/name matches beneath a parent already linked to a canonical locality.
    $existingNameMatch = $pdo->prepare("UPDATE locality_import_candidates c
      LEFT JOIN locality_import_candidates p ON p.batch_id=c.batch_id AND p.source_record_key=c.parent_source_key
      LEFT JOIN community_localities ep ON ep.source_publisher=? AND ep.source_record_key=c.parent_source_key
      INNER JOIN community_localities e ON e.locality_type=c.locality_type
        AND e.parent_id=COALESCE(p.matched_locality_id,ep.id)
        AND ((c.name_bn IS NOT NULL AND e.name_bn=c.name_bn) OR (c.name_en IS NOT NULL AND e.name_en=c.name_en))
      SET c.validation_status='duplicate_existing',c.matched_locality_id=e.id,
          c.validation_message='একই parent-এর অধীনে একই locality type ও নাম canonical registry-তে আছে।'
      WHERE c.batch_id=? AND c.validation_status IN ('valid','warning')");
    $existingNameMatch->execute([$publisher,$batchId]);

    // Root-level duplicates are checked separately because they have no parent key.
    $existingRootMatch = $pdo->prepare("UPDATE locality_import_candidates c
      INNER JOIN community_localities e ON e.parent_id IS NULL AND e.locality_type=c.locality_type
        AND ((c.name_bn IS NOT NULL AND e.name_bn=c.name_bn) OR (c.name_en IS NOT NULL AND e.name_en=c.name_en))
      SET c.validation_status='duplicate_existing',c.matched_locality_id=e.id,
          c.validation_message='একই root locality type ও নাম canonical registry-তে আছে।'
      WHERE c.batch_id=? AND c.parent_source_key IS NULL AND c.validation_status IN ('valid','warning')");
    $existingRootMatch->execute([$batchId]);

    // Flag same-type, same-parent, same-normalized-name collisions for human review.
    $pdo->exec("UPDATE locality_import_candidates c
      INNER JOIN (
        SELECT batch_id,locality_type,parent_source_key,normalized_name
        FROM locality_import_candidates WHERE batch_id=" . (int) $batchId . "
        GROUP BY batch_id,locality_type,parent_source_key,normalized_name HAVING COUNT(*)>1
      ) d ON d.batch_id=c.batch_id AND d.locality_type=c.locality_type
        AND d.parent_source_key <=> c.parent_source_key AND d.normalized_name=c.normalized_name
      SET c.validation_status='duplicate_batch',c.validation_message='একই parent-এর অধীনে একই নাম ও locality type একাধিকবার আছে; যাচাই প্রয়োজন.'
      WHERE c.validation_status IN ('valid','warning')");

    $counts = $pdo->prepare("SELECT
      COUNT(*) AS total_records,
      SUM(validation_status='valid') AS valid_records,
      SUM(validation_status='warning') AS warning_records,
      SUM(validation_status IN ('duplicate_batch','duplicate_existing')) AS duplicate_records,
      SUM(validation_status='invalid') AS invalid_records
      FROM locality_import_candidates WHERE batch_id=?");
    $counts->execute([$batchId]);
    $summary = $counts->fetch(PDO::FETCH_ASSOC);
    $finish = $pdo->prepare("UPDATE locality_import_batches SET total_records=?,valid_records=?,warning_records=?,duplicate_records=?,invalid_records=?,status='preview' WHERE id=?");
    $finish->execute([
        (int) $summary['total_records'], (int) $summary['valid_records'],
        (int) $summary['warning_records'], (int) $summary['duplicate_records'],
        (int) $summary['invalid_records'], $batchId
    ]);
    echo "Preview batch #{$batchId}\n";
    echo "SHA-256: {$sha256}\n";
    echo "Records: " . (int) $summary['total_records'] . "\n";
    echo "Valid: " . (int) $summary['valid_records'] . " | Warnings: " . (int) $summary['warning_records']
        . " | Duplicates: " . (int) $summary['duplicate_records'] . " | Invalid: " . (int) $summary['invalid_records'] . "\n";
    echo "Canonical locality table was not changed.\n";
} catch (Throwable $error) {
    if (is_resource($handle)) fclose($handle);
    $failed = $pdo->prepare("UPDATE locality_import_batches SET status='failed',review_note=? WHERE id=?");
    $failed->execute([substr($error->getMessage(), 0, 1000), $batchId]);
    fwrite(STDERR, "Preview failed for batch #{$batchId}: " . $error->getMessage() . "\n");
    exit(1);
}
