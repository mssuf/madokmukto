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
