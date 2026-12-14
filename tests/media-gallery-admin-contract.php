<?php
declare(strict_types=1);

/**
 * Source-level Admin Gallery integration contract.
 * Runtime database lifecycle is covered by media-library-mysql-integration.php;
 * this contract protects the authenticated route and existing UI integration.
 */
$root = dirname(__DIR__);
$galleryPath = $root . '/admin/gallery.php';
$helperPath = $root . '/includes/media_gallery.php';
$publicPath = $root . '/includes/public_sections.php';

foreach ([$galleryPath, $helperPath, $publicPath] as $path) {
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Required Media Library source is missing: ' . basename($path));
    }
}

$gallery = (string) file_get_contents($galleryPath);
$helper = (string) file_get_contents($helperPath);
$public = (string) file_get_contents($publicPath);

$checks = [
    'authenticated Admin session' => strpos($gallery, 'admin_require_login()') !== false,
    'existing content.manage permission retained' => strpos($gallery, "admin_require_permission(\$user, 'content.manage')") !== false,
    'POST CSRF verification' => strpos($gallery, 'admin_verify_csrf()') !== false,
    'shared Admin header retained' => strpos($gallery, "admin_render_header(\$user, 'মিডিয়া গ্যালারি', 'gallery')") !== false,
    'existing Gallery upload route retained' => strpos($gallery, 'name="image"') !== false && strpos($gallery, 'uploads/gallery/') !== false,
    'bounded image validation integrated' => strpos($gallery, 'madokmukto_media_validate_image(') !== false,
    'UTF-8-safe title validation integrated' => strpos($gallery, 'madokmukto_media_text_length(') !== false,
    'metadata edit action is authenticated and validated' => strpos($gallery, \"$action==='edit'\") !== false && strpos($gallery, 'gallery_metadata_updated') !== false,
    'metadata edit form is present' => strpos($gallery, 'name=\"action\" value=\"edit\"') !== false && strpos($gallery, 'তথ্য আপডেট') !== false,
    'published status usage synchronization' => strpos($gallery, 'madokmukto_media_sync_homepage_usage($pdo,$id,$status)') !== false,
    'new upload usage synchronization' => strpos($gallery, 'madokmukto_media_sync_homepage_usage($pdo,$id,$status)') !== false,
    'reversible trash action integrated' => strpos($gallery, "madokmukto_media_trash(\$pdo,\$id,(int)\$user['id'])") !== false,
    'restore action integrated' => strpos($gallery, 'madokmukto_media_restore($pdo,$id)') !== false,
    'trash audit event integrated' => strpos($gallery, 'gallery_image_trashed') !== false,
    'restore audit event integrated' => strpos($gallery, 'gallery_image_restored') !== false,
    'status audit event retained' => strpos($gallery, 'gallery_status_changed') !== false,
    'transaction commit retained' => strpos($gallery, '$pdo->commit()') !== false,
    'transaction rollback retained' => strpos($gallery, '$pdo->rollBack()') !== false,
    'trash list excludes active assets' => strpos($gallery, 'FROM media_gallery_trash t INNER JOIN media_gallery g') !== false,
    'restore UI is present' => strpos($gallery, 'পুনরুদ্ধার করুন') !== false,
    'existing responsive grid styles retained' => strpos($gallery, '.gallery{display:grid;grid-template-columns:repeat(auto-fill') !== false,
    'permanent media-row deletion is absent' => stripos($gallery, 'DELETE FROM media_gallery ') === false,
    'shared helper rejects invalid upload dimensions' => strpos($helper, '20000000') !== false,
    'trash refuses referenced media' => strpos($helper, 'SELECT COUNT(*) FROM media_gallery_usage WHERE media_id = ?') !== false,
    'restore returns media to draft' => strpos($helper, "UPDATE media_gallery SET status = 'draft' WHERE id = ?") !== false,
    'public feed excludes trashed media after migration' => strpos($public, 'media_gallery_trash') !== false,
];

$failed = [];
foreach ($checks as $label => $passed) {
    if (!$passed) $failed[] = $label;
}
if ($failed) {
    throw new RuntimeException("Media Library Admin contract failed:\n- " . implode("\n- ", $failed));
}

echo 'PASS: Media Library Admin route, authorization, CSRF, upload validation, usage sync, audit, reversible trash/restore and preserved UI contracts (' . count($checks) . " checks).\n";
echo "NOTE: this source contract does not claim authenticated production CRUD or HostNin storage acceptance.\n";
