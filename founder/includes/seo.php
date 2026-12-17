<?php
declare(strict_types=1);

/** Emit conservative Schema.org data using only approved, verified public facts. */
function founder_schema_json(array $profile, string $description, string $language): string
{
    $organizationId = rtrim($profile['organization_url'], '/') . '/#organization';
    $person = [
        '@type' => 'Person',
        '@id' => $profile['profile_url'] . '#person',
        'name' => $profile[$language === 'bn' ? 'name_bn' : 'name_en'],
        'jobTitle' => $profile[$language === 'bn' ? 'role_bn' : 'role_en'],
        'url' => $profile['profile_url'],
        'worksFor' => ['@id' => $organizationId],
        'description' => $description,
    ];
    if (!empty($profile['same_as'])) {
        $person['sameAs'] = array_values(array_filter($profile['same_as'], static function ($url) {
            return is_string($url) && filter_var($url, FILTER_VALIDATE_URL);
        }));
    }
    $organization = [
        '@type' => 'NGO',
        '@id' => $organizationId,
        'name' => $profile[$language === 'bn' ? 'organization_bn' : 'organization_en'],
        'url' => $profile['organization_url'],
        'foundingDate' => $profile['established_year'],
        'slogan' => $profile[$language === 'bn' ? 'tagline_bn' : 'tagline_en'],
        'description' => $profile[$language === 'bn' ? 'organization_type_bn' : 'organization_type_en'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $profile[$language === 'bn' ? 'office_bn' : 'office_en'],
            'addressCountry' => 'BD',
        ],
    ];
    return json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [$person, $organization, [
            '@type' => 'ProfilePage',
            '@id' => $profile['profile_url'] . '#webpage',
            'url' => $profile['profile_url'],
            'name' => $profile[$language === 'bn' ? 'name_bn' : 'name_en'] . ' — ' . $profile[$language === 'bn' ? 'organization_bn' : 'organization_en'],
            'inLanguage' => $language,
            'mainEntity' => ['@id' => $profile['profile_url'] . '#person'],
        ]],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '{}';
}
