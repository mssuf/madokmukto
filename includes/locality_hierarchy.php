<?php
declare(strict_types=1);

/** Shared locality hierarchy contract for Admin and public submission validation. */
function madokmukto_locality_parent_types(): array
{
    return [
        'division' => [],
        'district' => ['division'],
        'upazila' => ['district'],
        'city_corporation' => ['district'],
        'municipality' => ['upazila', 'district'],
        'union' => ['upazila'],
        'thana' => ['district'],
        'metropolitan_thana' => ['city_corporation'],
        'ward' => ['union', 'municipality', 'city_corporation', 'thana', 'metropolitan_thana'],
        'mouza' => ['union', 'ward'],
        'village' => ['union', 'ward', 'mouza'],
        'neighbourhood' => ['municipality', 'city_corporation', 'thana', 'metropolitan_thana', 'ward'],
    ];
}
function madokmukto_locality_parent_allowed(string $childType, string $parentType): bool
{
    $parents = madokmukto_locality_parent_types();
    return isset($parents[$childType]) && in_array($parentType, $parents[$childType], true);
}
function madokmukto_locality_root_types(): array
{
    return ['union', 'municipality', 'city_corporation', 'thana', 'metropolitan_thana'];
}

/**
 * Fetch and validate a complete active ancestor chain from child to root.
 * Throws on missing/inactive ancestors, cycles, invalid typed edges or excess depth.
 */
function madokmukto_locality_fetch_chain(PDO $pdo, int $localityId, int $maxDepth = 12): array
{
    if ($localityId < 1 || $maxDepth < 1 || $maxDepth > 32) {
        throw new InvalidArgumentException('এলাকার পরিচয় বা গভীরতা সঠিক নয়।');
    }
    $query = $pdo->prepare('SELECT id,parent_id,locality_type FROM community_localities WHERE id=? AND is_active=1 LIMIT 1');
    $chain = [];
    $seen = [];
    $currentId = $localityId;
    for ($depth = 0; $depth < $maxDepth; $depth++) {
        if (isset($seen[$currentId])) {
            throw new InvalidArgumentException('এলাকার অভিভাবক-সম্পর্কে চক্র পাওয়া গেছে।');
        }
        $seen[$currentId] = true;
        $query->execute([$currentId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new InvalidArgumentException('এলাকার পূর্ববর্তী অভিভাবক পাওয়া যায়নি।');
        }
        $chain[] = $row;
        if ($row['parent_id'] === null) {
            if (!in_array($row['locality_type'], ['division','union','municipality'], true)) {
                throw new InvalidArgumentException('এলাকার পূর্ণ প্রশাসনিক অভিভাবক-শৃঙ্খল সঠিক নয়।');
            }
            return $chain;
        }
        $parentId = (int) $row['parent_id'];
        if ($parentId < 1 || isset($seen[$parentId])) {
            throw new InvalidArgumentException('এলাকার অভিভাবক-সম্পর্কে চক্র পাওয়া গেছে।');
        }
        $query->execute([$parentId]);
        $parent = $query->fetch(PDO::FETCH_ASSOC);
        if (!$parent || !madokmukto_locality_parent_allowed((string) $row['locality_type'], (string) $parent['locality_type'])) {
            throw new InvalidArgumentException('এলাকার পূর্ণ প্রশাসনিক অভিভাবক-শৃঙ্খল সঠিক নয়।');
        }
        $currentId = $parentId;
    }
    throw new InvalidArgumentException('এলাকার অভিভাবক-শৃঙ্খল অনুমোদিত গভীরতার চেয়ে বেশি।');
}
