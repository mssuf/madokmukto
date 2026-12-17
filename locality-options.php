<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: public, max-age=180, stale-while-revalidate=300');

function locality_allowed_child_types(string $parentType): array {
    // This is the public API's authoritative subset of the Admin hierarchy map.
    // Keep each transition explicit; never expose arbitrary active children.
    $allowed = [
        'division' => ['district'],
        'district' => ['upazila','thana','metropolitan_thana','city_corporation','municipality'],
        'upazila' => ['union','municipality']
    ];
    return $allowed[$parentType] ?? [];
}
function locality_page_args(): array {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(1000, (int) ($_GET['per_page'] ?? 1000)));
    $offset = ($page - 1) * $perPage;
    if ($offset > 1000000) {
        locality_json(['ok'=>false,'items'=>[],'message'=>'পৃষ্ঠা নম্বর অনুমোদিত সীমার বাইরে।'],400);
    }
    return [$page, $perPage, $offset];
}
function locality_page_payload(array $items, int $page, int $perPage): array {
    $hasMore = count($items) > $perPage;
    if ($hasMore) $items = array_slice($items, 0, $perPage);
    return [
        'items'=>$items,
        'page'=>$page,
        'per_page'=>$perPage,
        'has_more'=>$hasMore,
        'next_page'=>$hasMore ? $page + 1 : null,
        // Retained for older public clients during the rollout.
        'truncated'=>$hasMore,
        'limit'=>$perPage
    ];
}
function locality_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    locality_json(['ok'=>false,'items'=>[],'message'=>'শুধু GET অনুরোধ গ্রহণযোগ্য।'],405);
}
try {
    $pdo = require __DIR__ . '/includes/db.php';
    $mode = (string) ($_GET['mode'] ?? '');
    if ($mode === 'roots') {
        list($page, $perPage, $offset) = locality_page_args();
        $search = trim((string) ($_GET['q'] ?? ''));
        $legacyOnly = (string) ($_GET['scope'] ?? '') === 'legacy';
        if (!$legacyOnly && mb_strlen($search) < 2) {
            locality_json(['ok'=>false,'items'=>[],'message'=>'এলাকার নামের অন্তত ২টি অক্ষর লিখুন।'],400);
        }
        if (mb_strlen($search) > 120) {
            locality_json(['ok'=>false,'items'=>[],'message'=>'এলাকার নাম ১২০ অক্ষরের মধ্যে লিখুন।'],400);
        }
        $types = ['union','municipality','city_corporation','thana','metropolitan_thana'];
        $placeholders = implode(',', array_fill(0, count($types), '?'));
        $sql = "SELECT id,parent_id,locality_type AS type,COALESCE(NULLIF(name_bn,''),name_en) AS name
          FROM community_localities
          WHERE is_active=1 AND locality_type IN ($placeholders)";
        $params = $types;
        if ($legacyOnly) {
            $sql .= " AND parent_id IS NULL AND locality_type IN ('union','municipality')";
        }
        if ($search !== '') {
            $sql .= " AND (name_bn LIKE ? OR name_en LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= " ORDER BY FIELD(locality_type,'union','municipality','city_corporation','thana','metropolitan_thana'),sort_order,name_bn,id LIMIT " . ($perPage + 1) . " OFFSET " . $offset;
        $query = $pdo->prepare($sql);
        $query->execute($params);
        $payload = locality_page_payload($query->fetchAll(PDO::FETCH_ASSOC), $page, $perPage);
        locality_json(array_merge(['ok'=>true,'scope'=>$legacyOnly?'legacy':'search'], $payload));
    }
    if ($mode === 'top') {
        $query = $pdo->query("SELECT id,parent_id,locality_type AS type,COALESCE(NULLIF(name_bn,''),name_en) AS name
          FROM community_localities WHERE is_active=1 AND locality_type='division'
          ORDER BY sort_order,name_bn,id LIMIT 20");
        locality_json(['ok'=>true,'items'=>$query->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($mode === 'children') {
        list($page, $perPage, $offset) = locality_page_args();
        $parentId = (int) ($_GET['parent_id'] ?? 0);
        if ($parentId < 1) locality_json(['ok'=>false,'items'=>[],'message'=>'অভিভাবক এলাকার পরিচয় সঠিক নয়।'],400);
        $parent = $pdo->prepare("SELECT locality_type FROM community_localities WHERE id=? AND is_active=1 LIMIT 1");
        $parent->execute([$parentId]);
        $parentType = $parent->fetchColumn();
        $allowedTypes = locality_allowed_child_types((string) $parentType);
        if (!$allowedTypes) {
            locality_json(['ok'=>false,'items'=>[],'message'=>'এই স্তরের অধীন এলাকা নির্বাচন করা যাবে না।'],404);
        }
        $typePlaceholders = implode(',', array_fill(0, count($allowedTypes), '?'));
        $query = $pdo->prepare("SELECT id,parent_id,locality_type AS type,COALESCE(NULLIF(name_bn,''),name_en) AS name
          FROM community_localities WHERE parent_id=? AND is_active=1 AND locality_type IN (" . $typePlaceholders . ")
          ORDER BY FIELD(locality_type,'district','upazila','thana','metropolitan_thana','city_corporation','municipality','union'),sort_order,name_bn,id
          LIMIT " . ($perPage + 1) . " OFFSET " . $offset);
        $query->execute(array_merge([$parentId], $allowedTypes));
        locality_json(array_merge(['ok'=>true], locality_page_payload($query->fetchAll(PDO::FETCH_ASSOC), $page, $perPage)));
    }
    if ($mode === 'places') {
        list($page, $perPage, $offset) = locality_page_args();
        $parentId = (int) ($_GET['parent_id'] ?? 0);
        if ($parentId < 1) locality_json(['ok'=>false,'items'=>[],'message'=>'ইউনিয়ন/পৌরসভা/সিটি কর্পোরেশনের পরিচয় সঠিক নয়।'],400);
        $root = $pdo->prepare("SELECT id FROM community_localities WHERE id=? AND is_active=1 AND locality_type IN ('union','municipality','city_corporation','thana','metropolitan_thana') LIMIT 1");
        $root->execute([$parentId]);
        if (!$root->fetchColumn()) locality_json(['ok'=>false,'items'=>[],'message'=>'নির্বাচিত প্রশাসনিক এলাকা পাওয়া যায়নি।'],404);
        // Traverse only explicitly supported parent→child paths. Do not return
        // arbitrary descendants: a malformed ward/mouza must never be exposed
        // beneath an unrelated administrative root.
        $query = $pdo->prepare("SELECT DISTINCT l.id,l.parent_id,l.sort_order,l.name_bn,l.locality_type AS type,COALESCE(NULLIF(l.name_bn,''),l.name_en) AS name
          FROM community_localities r
          JOIN community_localities l ON l.is_active=1
          LEFT JOIN community_localities p ON p.id=l.parent_id AND p.is_active=1
          LEFT JOIN community_localities g ON g.id=p.parent_id AND g.is_active=1
          WHERE r.id=? AND r.is_active=1
            AND (
              (l.parent_id=r.id AND (
                (r.locality_type='union' AND l.locality_type IN ('ward','mouza','village')) OR
                (r.locality_type IN ('municipality','city_corporation','thana','metropolitan_thana') AND l.locality_type IN ('ward','neighbourhood'))
              ))
              OR
              (p.parent_id=r.id AND (
                (r.locality_type='union' AND p.locality_type='ward' AND l.locality_type IN ('mouza','village')) OR
                (r.locality_type='union' AND p.locality_type='mouza' AND l.locality_type='village') OR
                (r.locality_type IN ('municipality','city_corporation','thana','metropolitan_thana') AND p.locality_type='ward' AND l.locality_type='neighbourhood')
              ))
              OR
              (g.parent_id=r.id AND r.locality_type='union' AND g.locality_type='ward'
                AND p.locality_type='mouza' AND l.locality_type='village')
            )
          ORDER BY FIELD(l.locality_type,'ward','mouza','village','neighbourhood'),l.sort_order,l.name_bn,l.id
          LIMIT " . ($perPage + 1) . " OFFSET " . $offset);
        $query->execute([$parentId]);
        locality_json(array_merge(['ok'=>true], locality_page_payload($query->fetchAll(PDO::FETCH_ASSOC), $page, $perPage)));
    }
    locality_json(['ok'=>false,'items'=>[],'message'=>'অনুরোধের ধরন সঠিক নয়।'],400);
} catch (Throwable $error) {
    error_log('Public locality options failed: ' . get_class($error) . ' ' . $error->getMessage());
    locality_json(['ok'=>false,'items'=>[],'message'=>'এলাকার তালিকা সাময়িকভাবে পাওয়া যাচ্ছে না।'],503);
}
