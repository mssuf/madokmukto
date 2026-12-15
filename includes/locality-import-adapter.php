<?php
declare(strict_types=1);

/**
 * Resolve the immediate parent from the source's discriminated relations.
 * Prefer the closest supported parent for the entity kind; never select an
 * ancestor (for example, an upazila) when a village's union is available.
 */
function locality_import_text_length(string $value): int
{
    if ($value === '') return 0;
    $length = preg_match_all('/./us', $value, $matches);
    return $length === false ? PHP_INT_MAX : $length;
}

function locality_import_parent_key(array $record, string $type): string
{
    $relations = is_array($record['relations'] ?? null) ? $record['relations'] : [];
    $explicit = trim((string) ($record['parentKey'] ?? $relations['parentKey'] ?? ''));
    if ($explicit !== '') return $explicit;

    // Child localities must prefer their explicit immediate-parent relation
    // before any flattened ancestor keys. In particular, a village's
    // localArea may identify a ward or mouza while unionKey is only an ancestor.
    $childTypes = ['ward', 'mouza', 'village', 'neighbourhood'];
    $relationOrder = in_array($type, $childTypes, true)
        ? ['parent', 'localArea']
        : ['parent', 'administrativeArea', 'localArea'];

    foreach ($relationOrder as $relationName) {
        if (isset($relations[$relationName]) && is_array($relations[$relationName])) {
            $value = trim((string) ($relations[$relationName]['key'] ?? ''));
            if ($value !== '') return $value;
        }
    }

    $flatKeysByType = [
        'district' => ['divisionKey'],
        'upazila' => ['zillaKey', 'districtKey'],
        'thana' => ['zillaKey', 'districtKey'],
        'metropolitan_thana' => ['zillaKey', 'districtKey'],
        'city_corporation' => ['zillaKey', 'districtKey'],
        'municipality' => ['upazilaKey', 'zillaKey', 'districtKey'],
        'union' => ['upazilaKey'],
        'ward' => ['unionKey', 'municipalityKey', 'cityCorporationKey', 'thanaKey', 'metropolitanThanaKey'],
        'mouza' => ['wardKey', 'unionKey'],
        'village' => ['mouzaKey', 'wardKey', 'unionKey'],
        'neighbourhood' => ['wardKey', 'mouzaKey', 'municipalityKey', 'cityCorporationKey', 'thanaKey', 'metropolitanThanaKey'],
    ];

    // Some publishers flatten relations into direct keys. When no explicit
    // immediate-parent relation exists, inspect the most specific key first.
    foreach ($flatKeysByType[$type] ?? [] as $field) {
        foreach ([$relations, $record] as $source) {
            if (isset($source[$field]) && is_string($source[$field])) {
                $value = trim($source[$field]);
                if ($value !== '') return $value;
            }
        }
    }

    // Do not substitute an ancestor when the immediate parent relation is
    // missing. The preview must flag incomplete hierarchy instead.
    return '';
}
