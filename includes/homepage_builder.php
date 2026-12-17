<?php
declare(strict_types=1);

/** Enforce the maker-checker boundary independently of UI visibility. */
function madokmukto_homepage_revision_can_be_approved_by(array $revision, int $actorId): bool
{
    return ($revision['status'] ?? '') === 'draft'
        && $actorId > 0
        && isset($revision['created_by'])
        && (int) $revision['created_by'] > 0
        && (int) $revision['created_by'] !== $actorId;
}

/** The approver must not publish the revision they approved. */
function madokmukto_homepage_revision_can_be_published_by(array $revision, int $actorId): bool
{
    return ($revision['status'] ?? '') === 'approved'
        && $actorId > 0
        && isset($revision['approved_by'])
        && (int) $revision['approved_by'] > 0
        && (int) $revision['approved_by'] !== $actorId;
}

/** Rollback drafts may only be created from an already published revision. */
function madokmukto_homepage_revision_can_be_rolled_back(array $revision): bool
{
    return ($revision['status'] ?? '') === 'published';
}

/**
 * Explicitly allowlisted plain-text fields. Markup, URLs, media and executable
 * content are intentionally excluded from Admin editing.
 */
function madokmukto_homepage_copy_registry(): array
{
    return [
        'hero_tag' => ['label' => 'Hero eyebrow', 'max' => 100],
        'hero_text' => ['label' => 'Hero description', 'max' => 500],
        'about_kicker' => ['label' => 'About eyebrow', 'max' => 120],
        'about_title' => ['label' => 'About heading', 'max' => 240],
        'about_text' => ['label' => 'About description', 'max' => 600],
        'mission_title' => ['label' => 'Mission heading', 'max' => 160],
        'mission_text' => ['label' => 'Mission description', 'max' => 500],
        'work_kicker' => ['label' => 'Work eyebrow', 'max' => 120],
        'work_title' => ['label' => 'Work heading', 'max' => 240],
        'w1' => ['label' => 'Focus 1 title', 'max' => 120],
        'w1d' => ['label' => 'Focus 1 description', 'max' => 300],
        'w2' => ['label' => 'Focus 2 title', 'max' => 120],
        'w2d' => ['label' => 'Focus 2 description', 'max' => 300],
        'w3' => ['label' => 'Focus 3 title', 'max' => 120],
        'w3d' => ['label' => 'Focus 3 description', 'max' => 300],
        'w4' => ['label' => 'Focus 4 title', 'max' => 120],
        'w4d' => ['label' => 'Focus 4 description', 'max' => 300],
        'join_title' => ['label' => 'Participation heading', 'max' => 240],
        'join_text' => ['label' => 'Participation description', 'max' => 500],
        'contact_title' => ['label' => 'Contact heading', 'max' => 160],
    ];
}

/**
 * Fixed, code-owned section registry and allowlisted bilingual plain-text copy fields.
 * Markup, order, icons, media, CSS and behavior remain owned by existing templates.
 */
function madokmukto_homepage_section_registry(): array
{
    return [
        'hero' => ['label' => 'Hero / প্রধান পরিচিতি', 'default' => true],
        'impact' => ['label' => 'Impact strip / পরিচিতি ব্যান্ড', 'default' => true],
        'quick-links' => ['label' => 'Quick links / দ্রুত লিংক', 'default' => true],
        'about' => ['label' => 'About / আমাদের সম্পর্কে', 'default' => true],
        'work' => ['label' => 'Work / কার্যক্রমের ক্ষেত্র', 'default' => true],
        'news' => ['label' => 'News / সংবাদ', 'default' => true],
        'activities' => ['label' => 'Activities / কার্যক্রম', 'default' => true],
        'pages' => ['label' => 'Pages / তথ্য পেজ', 'default' => true],
        'community-impact' => ['label' => 'Community impact / জনকল্যাণ তথ্য', 'default' => true],
        'community-submit' => ['label' => 'Community submission / তথ্য জমা', 'default' => true],
        'funds' => ['label' => 'Funds / প্রকল্প ও তহবিল', 'default' => true],
        'gallery' => ['label' => 'Gallery / গ্যালারি', 'default' => true],
        'participate' => ['label' => 'Participate / অংশগ্রহণ', 'default' => true],
        'faq' => ['label' => 'FAQ / সাধারণ জিজ্ঞাসা', 'default' => true],
        'callout' => ['label' => 'Callout / আহ্বান ব্যান্ড', 'default' => true],
        'contact' => ['label' => 'Contact / যোগাযোগ', 'default' => true],
    ];
}

function madokmukto_homepage_default_payload(): array
{
    $sections = [];
    foreach (madokmukto_homepage_section_registry() as $key => $definition) {
        $sections[$key] = ['visible' => (bool) $definition['default']];
    }
    return ['schema_version' => 1, 'sections' => $sections, 'copy' => []];
}

/** Count Unicode code points even when the host PHP runtime lacks mbstring. */
function madokmukto_homepage_text_length(string $value): int
{
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    $count = preg_match_all('/./us', $value, $matches);
    if ($count === false) throw new InvalidArgumentException('Homepage text must be valid UTF-8.');
    return $count;
}

function madokmukto_homepage_validate_payload($payload): array
{
    $registry = madokmukto_homepage_section_registry();
    if (!is_array($payload)
        || array_diff(array_keys($payload), ['schema_version', 'sections', 'copy'])
        || array_diff(['schema_version', 'sections'], array_keys($payload))
        || (int) ($payload['schema_version'] ?? 0) !== 1 || !is_array($payload['sections'])
        || array_diff(array_keys($payload['sections']), array_keys($registry))
        || array_diff(array_keys($registry), array_keys($payload['sections']))) {
        throw new InvalidArgumentException('Homepage payload schema is invalid.');
    }
    $clean = ['schema_version' => 1, 'sections' => []];
    foreach ($registry as $key => $definition) {
        $section = $payload['sections'][$key] ?? null;
        if (!is_array($section) || array_keys($section) !== ['visible']
            || !is_bool($section['visible'])) {
            throw new InvalidArgumentException('Invalid homepage section: ' . $key);
        }
        $clean['sections'][$key] = ['visible' => $section['visible']];
    }
    $copy = $payload['copy'] ?? [];
    if (!is_array($copy) || array_diff(array_keys($copy), array_keys(madokmukto_homepage_copy_registry()))) {
        throw new InvalidArgumentException('Homepage copy fields are invalid.');
    }
    $clean['copy'] = [];
    foreach ($copy as $key => $translations) {
        if (!is_array($translations) || array_diff(array_keys($translations), ['bn', 'en'])) {
            throw new InvalidArgumentException('Invalid translation field: ' . $key);
        }
        foreach ($translations as $language => $value) {
            $max = madokmukto_homepage_copy_registry()[$key]['max'];
            $length = is_string($value) ? madokmukto_homepage_text_length($value) : 0;
            if (!is_string($value) || $length > $max || preg_match('/[<>\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]/', $value)) {
                throw new InvalidArgumentException('Invalid text value: ' . $key);
            }
            $clean['copy'][$key][$language] = trim($value);
        }
    }
    return $clean;
}

/** Apply only allowlisted plain-text overrides to the existing translation dictionary. */
function madokmukto_homepage_apply_copy(array $translations): array
{
    $payload = madokmukto_homepage_public_payload();
    foreach ($payload['copy'] as $key => $values) {
        foreach (['bn', 'en'] as $language) {
            if (isset($values[$language])) $translations[$language][$key] = $values[$language];
        }
    }
    return $translations;
}

/** Public rendering reads only the approved publication pointer; failures preserve current markup. */
function madokmukto_homepage_public_payload(): array
{
    static $payload = null;
    if (isset($GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD']) && is_array($GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD'])) {
        return madokmukto_homepage_validate_payload($GLOBALS['MADOKMUKTO_HOMEPAGE_PREVIEW_PAYLOAD']);
    }
    if (is_array($payload)) return $payload;
    $payload = madokmukto_homepage_default_payload();
    try {
        $pdo = require __DIR__ . '/db.php';
        $stmt = $pdo->query(
            'SELECT r.payload_json FROM homepage_publication p
             INNER JOIN homepage_revisions r ON r.id = p.revision_id AND r.status = \'published\'
             WHERE p.id = 1 LIMIT 1'
        );
        $json = $stmt->fetchColumn();
        if (is_string($json) && $json !== '') {
            $decoded = json_decode($json, true);
            $payload = madokmukto_homepage_validate_payload($decoded);
        }
    } catch (Throwable $ignored) {
        // Before migration or during DB outages, retain the existing hard-coded homepage.
    }
    return $payload;
}

function madokmukto_homepage_section_visible(string $key): bool
{
    $registry = madokmukto_homepage_section_registry();
    if (!isset($registry[$key])) return true;
    $payload = madokmukto_homepage_public_payload();
    return (bool) ($payload['sections'][$key]['visible'] ?? $registry[$key]['default']);
}

/** Return an in-page anchor only when its target section is currently visible. */
function madokmukto_homepage_section_href(string $key, string $fallback): string
{
    $registry = madokmukto_homepage_section_registry();
    if (!isset($registry[$key]) || !madokmukto_homepage_section_visible($key)) {
        return $fallback;
    }
    $anchor = $key === 'hero' ? 'home' : $key;
    return '#' . $anchor;
}
