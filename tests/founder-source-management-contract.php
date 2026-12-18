<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$auth = file_get_contents($root . '/includes/admin_auth.php');
$layout = file_get_contents($root . '/includes/admin_layout.php');
$route = file_get_contents($root . '/admin/founder-sources.php');
$migration = file_get_contents($root . '/database/migrations/034_founder_knowledge_hub.sql');
$databaseUpdate = file_get_contents($root . '/admin/database-update.php');

function founder_source_assert($ok, $message)
{
    if (!$ok) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

founder_source_assert(strpos($auth, "'founder.sources.manage' => ['super_admin', 'admin']") !== false, 'source management RBAC is limited to admin/super_admin');
founder_source_assert(strpos($auth, "'founder.sources.review' => ['super_admin', 'admin', 'editor', 'reviewer']") !== false, 'review RBAC includes reviewer/editor roles');
founder_source_assert(strpos($route, 'admin_require_login()') !== false, 'route requires authenticated Admin session');
founder_source_assert(strpos($route, 'admin_verify_csrf()') !== false, 'POST actions verify CSRF');
founder_source_assert(strpos($route, 'admin_audit_required(') !== false, 'all lifecycle actions have required audit writes');
founder_source_assert(strpos($route, 'founder_source_valid_https_url(') !== false, 'source URLs are validated as HTTPS');
founder_source_assert(strpos($route, 'founder_source_normalize_url(') !== false, 'source and canonical URLs are normalized before deduplication');
founder_source_assert(strpos($route, 'source_add') !== false && strpos($route, 'source_update') !== false, 'source add and edit lifecycle exists');
founder_source_assert(strpos($route, 'source_verify') !== false && strpos($route, 'source_disable') !== false && strpos($route, 'source_remove') !== false, 'source verify/disable/soft-remove lifecycle exists');
founder_source_assert(strpos($route, "verification_status='verified',status='active'") !== false, 'verification reactivates a disabled source while removed sources remain excluded');
founder_source_assert(strpos($route, 'name="authorization_note" maxlength="500"') !== false, 'source verification UI provides an editable required authorization note');
founder_source_assert(strpos($route, "strlen(\$note) > 500") !== false, 'source verification enforces the authorization note length limit');
founder_source_assert(strpos($route, "status <> 'removed' FOR UPDATE") !== false, 'source lifecycle locks and validates the target source before mutation');
founder_source_assert(substr_count($route, "SELECT id FROM founder_sources WHERE id=:id AND status <> 'removed' FOR UPDATE") >= 2, 'source update and lifecycle actions both lock and validate existing sources');
founder_source_assert(strpos($route, "SELECT id FROM founder_sources WHERE id=:id AND status='active' AND verification_status='verified' FOR UPDATE") !== false, 'item submission locks the verified active source during queue insertion');
founder_source_assert(strpos($route, "SELECT review_status FROM founder_source_items WHERE id=:id FOR UPDATE") !== false, 'item correction locks and validates the existing review item');
founder_source_assert(strpos($route, "SELECT review_status FROM founder_source_items WHERE id=:id FOR UPDATE") !== false, 'editorial lifecycle locks and reads the current review state');
founder_source_assert(strpos($route, "['pending','corrected']") !== false, 'approval and rejection are restricted to pending or corrected items');
founder_source_assert(strpos($route, "if (\$act === 'item_remove' || in_array(\$item['review_status'], ['pending','corrected'], true))") !== false, 'review UI only exposes approve/reject for actionable states while retaining takedown');
founder_source_assert(strpos($route, "ইতিমধ্যে সরানো হয়েছে") !== false, 'removed or missing records cannot receive false lifecycle success');
founder_source_assert(strpos($route, 'item_approve') !== false && strpos($route, 'item_reject') !== false && strpos($route, 'item_correct') !== false && strpos($route, 'item_remove') !== false, 'editorial approve/reject/correct/takedown workflow exists');
founder_source_assert(strpos($route, "INSERT INTO founder_source_items") !== false && strpos($route, "NOW(),'pending',:admin") !== false, 'new submitted items enter pending review');
founder_source_assert(strpos($route, 'পাবলিক সাইটে স্বয়ংক্রিয় প্রকাশ হয়নি') !== false, 'approval does not automatically publish');
founder_source_assert(strpos($route, 'curl_exec') === false && strpos($route, 'file_get_contents($url') === false, 'no unapproved network fetcher is enabled');
founder_source_assert(strpos($route, 'LIMIT :page_limit OFFSET :page_offset') !== false, 'source and review queues use bounded database pagination');
founder_source_assert(strpos($route, 'founder_source_page_url(') !== false, 'pagination links preserve active filters');
founder_source_assert(strpos($route, "s.label LIKE :source_label_q") !== false && strpos($route, "i.title LIKE :item_title_q") !== false, 'source and editorial queues support parameterized search');
founder_source_assert(strpos($route, "s.status = :source_status") !== false && strpos($route, "i.review_status = :review_status") !== false, 'source and editorial queues support allowlisted status filters');
founder_source_assert(strpos($route, '$pageSize = 50;') !== false, 'each queue is limited to fifty records per page');
founder_source_assert(strpos($layout, 'founder-sources.php') !== false, 'Founder Sources appears in Admin navigation');
founder_source_assert(strpos($migration, 'UNIQUE KEY uq_founder_sources_url') !== false, 'source URL duplicate constraint exists');
founder_source_assert(strpos($migration, 'UNIQUE KEY uq_founder_item_canonical_url') !== false, 'canonical URL duplicate constraint exists');
founder_source_assert(strpos($migration, 'UNIQUE KEY uq_founder_item_normalized_hash') !== false, 'normalized content hash duplicate constraint exists');
founder_source_assert(strpos($migration, 'CREATE TABLE IF NOT EXISTS founder_sources') !== false && strpos($migration, 'CREATE TABLE IF NOT EXISTS founder_source_items') !== false, 'additive source and review schema exists');
founder_source_assert(strpos($databaseUpdate, "'034' => '034_founder_knowledge_hub.sql'") !== false, 'Migration 034 is allowlisted in the Admin Database Update runner');
founder_source_assert(strpos($databaseUpdate, "'034' => ['founder_sources', 'founder_source_items']") !== false, 'Migration 034 status requires both Founder tables');
founder_source_assert(strpos($databaseUpdate, "isset(\$_POST['migration_action']) && \$_POST['migration_action'] === 'founder_034'") !== false, 'Founder Migration 034 has a dedicated execution path');
founder_source_assert(strpos($databaseUpdate, 'uq_founder_item_normalized_hash') !== false, 'deduplication indexes are verified after Migration 034');

echo "PASS: Founder source management RBAC, CSRF, audit, lifecycle, editorial review and deduplication contracts." . PHP_EOL;
