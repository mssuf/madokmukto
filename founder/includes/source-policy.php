<?php
declare(strict_types=1);

/**
 * Source-ingestion guardrails.
 * Only public, relevant sources explicitly registered by the organization may be collected.
 * API credentials must be stored server-side outside the web root.
 */
return [
    'mode' => 'review_required',
    'automatic_publication' => false,
    'collect_private_content' => false,
    'respect_platform_terms' => true,
    'require_source_url' => true,
    'require_collected_at' => true,
    'require_human_verification' => true,
    'allowed_source_types' => ['official_website', 'official_social_account', 'news', 'public_document'],
    'registered_sources' => [],
];
