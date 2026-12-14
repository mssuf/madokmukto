<?php
declare(strict_types=1);

/**
 * Shared validation for the existing Media Gallery upload flow.
 * Keep limits conservative for shared hosting and avoid decoding image pixels.
 */
function madokmukto_media_text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    $count = preg_match_all('/./us', $value, $matches);
    if ($count === false) {
        throw new InvalidArgumentException('Invalid UTF-8 text.');
    }
    return $count;
}

/**
 * Validate the actual image header and bound dimensions before moving the file.
 * Returns the canonical extension for the detected image format.
 */
function madokmukto_media_validate_image(string $path, string $mime, int $size): string
{
    if ($size < 1 || $size > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('ছবির সর্বোচ্চ সাইজ ৫ MB।');
    }
    if (!is_file($path) || !is_readable($path)) {
        throw new InvalidArgumentException('আপলোড করা ছবিটি পড়া যাচ্ছে না।');
    }

    $allowed = [
        'image/jpeg' => ['extension' => 'jpg', 'type' => IMAGETYPE_JPEG],
        'image/png' => ['extension' => 'png', 'type' => IMAGETYPE_PNG],
        'image/webp' => ['extension' => 'webp', 'type' => defined('IMAGETYPE_WEBP') ? IMAGETYPE_WEBP : -1],
    ];
    if (!isset($allowed[$mime])) {
        throw new InvalidArgumentException('শুধু JPG, PNG অথবা WebP ছবি গ্রহণযোগ্য।');
    }

    $info = @getimagesize($path);
    if (!is_array($info) || !isset($info[0], $info[1], $info[2])) {
        throw new InvalidArgumentException('ছবির ফাইলটি বৈধ নয়।');
    }

    $width = (int) $info[0];
    $height = (int) $info[1];
    if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000
        || $height > 20000000 || $width > (int) floor(20000000 / $height)) {
        throw new InvalidArgumentException('ছবির মাত্রা অনুমোদিত সীমার বেশি। সর্বোচ্চ ২০ মেগাপিক্সেল গ্রহণযোগ্য।');
    }

    if ((int) $info[2] !== (int) $allowed[$mime]['type']) {
        throw new InvalidArgumentException('ছবির MIME type ও প্রকৃত ফরম্যাট মিলছে না।');
    }

    return $allowed[$mime]['extension'];
}

/** Translate PHP multipart upload failures into safe user-facing messages. */
function madokmukto_media_upload_error_message(int $error): string
{
    switch ($error) {
        case UPLOAD_ERR_OK:
            return '';
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'ছবির সর্বোচ্চ সাইজ ৫ MB।';
        case UPLOAD_ERR_PARTIAL:
            return 'ছবি সম্পূর্ণ আপলোড হয়নি। আবার চেষ্টা করুন।';
        case UPLOAD_ERR_NO_FILE:
            return 'একটি ছবি নির্বাচন করুন।';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
        case UPLOAD_ERR_EXTENSION:
            return 'সার্ভারে ছবি গ্রহণ করা যায়নি। পরে আবার চেষ্টা করুন।';
        default:
            return 'ছবি আপলোডে সমস্যা হয়েছে। আবার চেষ্টা করুন।';
    }
}

/** Check whether the additive Media Library lifecycle schema is installed. */
function madokmukto_media_lifecycle_ready(PDO $pdo): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN ('media_gallery_usage', 'media_gallery_trash')"
    );
    $stmt->execute();
    return (int) $stmt->fetchColumn() === 2;
}

/**
 * Keep the published Homepage Gallery feed reference in sync.
 * This tracks public publication usage; other modules can add their own
 * usage_type/usage_key rows before they begin referencing a media record.
 */
function madokmukto_media_sync_homepage_usage(PDO $pdo, int $mediaId, string $status): void
{
    if ($mediaId < 1 || !madokmukto_media_lifecycle_ready($pdo)) {
        throw new RuntimeException('Media Library lifecycle migration 027 is required.');
    }

    $delete = $pdo->prepare(
        "DELETE FROM media_gallery_usage
         WHERE media_id = ? AND usage_type = 'homepage_gallery' AND usage_key = 'published-feed'"
    );
    $delete->execute([$mediaId]);

    if ($status === 'published') {
        $trashed = $pdo->prepare('SELECT 1 FROM media_gallery_trash WHERE media_id = ? LIMIT 1');
        $trashed->execute([$mediaId]);
        if ($trashed->fetchColumn()) {
            throw new InvalidArgumentException('ট্র্যাশে থাকা ছবি প্রকাশ করা যাবে না। আগে পুনরুদ্ধার করুন।');
        }
        $insert = $pdo->prepare(
            "INSERT INTO media_gallery_usage (media_id, usage_type, usage_key)
             VALUES (?, 'homepage_gallery', 'published-feed')"
        );
        $insert->execute([$mediaId]);
    }
}

/** Move an unreferenced media record to reversible trash without deleting its file. */
function madokmukto_media_trash(PDO $pdo, int $mediaId, int $actorId): void
{
    if (!madokmukto_media_lifecycle_ready($pdo)) {
        throw new RuntimeException('Media Library-এর Usage/Trash সুবিধার জন্য Migration 027 প্রয়োগ করুন।');
    }
    $record = $pdo->prepare('SELECT id, status FROM media_gallery WHERE id = ? FOR UPDATE');
    $record->execute([$mediaId]);
    $row = $record->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new InvalidArgumentException('ছবিটি পাওয়া যায়নি।');
    }
    $usage = $pdo->prepare('SELECT COUNT(*) FROM media_gallery_usage WHERE media_id = ?');
    $usage->execute([$mediaId]);
    if ((int) $usage->fetchColumn() > 0) {
        throw new InvalidArgumentException('ছবিটি এখনো ব্যবহৃত হচ্ছে। আগে প্রকাশনা আর্কাইভ করুন বা ব্যবহার সরান।');
    }
    $insert = $pdo->prepare(
        "INSERT INTO media_gallery_trash (media_id, deleted_by, original_status)
         VALUES (?, ?, ?)"
    );
    $originalStatus = in_array($row['status'], ['draft', 'archived'], true) ? $row['status'] : 'archived';
    $insert->execute([$mediaId, $actorId > 0 ? $actorId : null, $originalStatus]);
}

/** Restore a trashed image as a draft; never silently republish it. */
function madokmukto_media_restore(PDO $pdo, int $mediaId): void
{
    if (!madokmukto_media_lifecycle_ready($pdo)) {
        throw new RuntimeException('Media Library-এর Usage/Trash সুবিধার জন্য Migration 027 প্রয়োগ করুন।');
    }
    $record = $pdo->prepare('SELECT id FROM media_gallery WHERE id = ? FOR UPDATE');
    $record->execute([$mediaId]);
    if (!$record->fetchColumn()) {
        throw new InvalidArgumentException('ছবিটি পাওয়া যায়নি।');
    }
    $remove = $pdo->prepare('DELETE FROM media_gallery_trash WHERE media_id = ?');
    $remove->execute([$mediaId]);
    if ($remove->rowCount() !== 1) {
        throw new InvalidArgumentException('ট্র্যাশে ছবিটি পাওয়া যায়নি।');
    }
    $update = $pdo->prepare("UPDATE media_gallery SET status = 'draft' WHERE id = ?");
    $update->execute([$mediaId]);
}
