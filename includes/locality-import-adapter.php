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

    $flatKeysByType = [
        'district' => ['divisionKey'],
        'upazila' => ['zillaKey', 'districtKey'],
        'city_corporation' => ['zillaKey', 'districtKey'],
        'municipality' => ['upazilaKey', 'zillaKey', 'districtKey'],
        'union' => ['upazilaKey'],
        'ward' => ['unionKey', 'municipalityKey', 'cityCorporationKey'],
        'mouza' => ['unionKey', 'wardKey'],
        'village' => ['unionKey', 'wardKey', 'mouzaKey'],
        'neighbourhood' => ['municipalityKey', 'cityCorporationKey', 'wardKey', 'mouzaKey'],
    ];

    // Source schemas may put direct relation keys either inside "relations"
    // or alongside the entity fields. Check the most specific key first.
    foreach ($flatKeysByType[$type] ?? [] as $field) {
        foreach ([$relations, $record] as $source) {
            if (isset($source[$field]) && is_string($source[$field])) {
                $value = trim($source[$field]);
                if ($value !== '') return $value;
            }
        }
    }

    $relationOrder = in_array($type, ['ward', 'mouza', 'village', 'neighbourhood'], true)
        ? ['parent', 'localArea', 'administrativeArea']
        : ['parent', 'administrativeArea', 'localArea'];

    foreach ($relationOrder as $relationName) {
        if (isset($relations[$relationName]) && is_array($relations[$relationName])) {
            $value = trim((string) ($relations[$relationName]['key'] ?? ''));
            if ($value !== '') return $value;
        }
    }

    // Last-resort ancestor fields are accepted only when no closer relation
    // was supplied; the preview's parent-type validation still applies.
    foreach (['zillaKey', 'districtKey', 'upazilaKey', 'unionKey', 'municipalityKey', 'cityCorporationKey', 'wardKey', 'mouzaKey', 'divisionKey'] as $field) {
        foreach ([$relations, $record] as $source) {
            if (isset($source[$field]) && is_string($source[$field])) {
                $value = trim($source[$field]);
                if ($value !== '') return $value;
            }
        }
    }

    return '';
}
