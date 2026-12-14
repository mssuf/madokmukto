<?php
declare(strict_types=1);

$host = getenv('MEDIA_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('MEDIA_TEST_DB_PORT') ?: '3306';
$name = getenv('MEDIA_TEST_DB_NAME') ?: 'media_library_test';
$user = getenv('MEDIA_TEST_DB_USER') ?: 'root';
$password = getenv('MEDIA_TEST_DB_PASSWORD') ?: '';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->exec("CREATE TABLE admin_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(40) NOT NULL,
    status VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE media_gallery (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title_bn VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("INSERT INTO admin_users(name,email,password_hash,role,status)
    VALUES('Media CI Admin','media-ci@example.invalid','not-a-login-hash','super_admin','active')");
$adminId = (int) $pdo->lastInsertId();

$insertMedia = $pdo->prepare("INSERT INTO media_gallery(title_bn,file_path,status) VALUES(?,?,?)");
$insertMedia->execute(['Published legacy media','uploads/gallery/published.jpg','published']);
$publishedId = (int) $pdo->lastInsertId();
$insertMedia->execute(['Draft legacy media','uploads/gallery/draft.jpg','draft']);
$draftId = (int) $pdo->lastInsertId();

$migration = file_get_contents(__DIR__ . '/../database/migrations/027_media_library_usage_and_trash.sql');
if (!is_string($migration) || trim($migration) === '') {
    throw new RuntimeException('Migration 027 is missing or empty.');
}
$pdo->exec($migration);
$pdo->exec($migration);

require_once __DIR__ . '/../includes/media_gallery.php';

$usageCount = (int) $pdo->query("SELECT COUNT(*) FROM media_gallery_usage WHERE media_id = {$publishedId} AND usage_type='homepage_gallery' AND usage_key='published-feed'")->fetchColumn();
if ($usageCount !== 1) {
    throw new RuntimeException('Migration 027 did not backfill exactly one published-feed usage row after replay.');
}
$draftUsageCount = (int) $pdo->query("SELECT COUNT(*) FROM media_gallery_usage WHERE media_id = {$draftId}")->fetchColumn();
if ($draftUsageCount !== 0) {
    throw new RuntimeException('Draft media was incorrectly registered as published usage.');
}

$expectInvalid = static function (callable $callback, string $message): void {
    try {
        $callback();
    } catch (InvalidArgumentException $error) {
        return;
    }
    throw new RuntimeException($message);
};

$expectInvalid(
    static function () use ($pdo, $publishedId, $adminId): void {
        $pdo->beginTransaction();
        try {
            madokmukto_media_trash($pdo, $publishedId, $adminId);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    },
    'Published media with an active usage reference was allowed into trash.'
);

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE media_gallery SET status='archived' WHERE id=?")->execute([$publishedId]);
    madokmukto_media_sync_homepage_usage($pdo, $publishedId, 'archived');
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}

$originalPath = (string) $pdo->query("SELECT file_path FROM media_gallery WHERE id={$publishedId}")->fetchColumn();
$pdo->beginTransaction();
try {
    madokmukto_media_trash($pdo, $publishedId, $adminId);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}

$trashCount = (int) $pdo->query("SELECT COUNT(*) FROM media_gallery_trash WHERE media_id={$publishedId}")->fetchColumn();
if ($trashCount !== 1) {
    throw new RuntimeException('Unreferenced archived media was not moved into reversible trash.');
}
if ((string) $pdo->query("SELECT file_path FROM media_gallery WHERE id={$publishedId}")->fetchColumn() !== $originalPath) {
    throw new RuntimeException('Trash operation changed the original media file path.');
}

$pdo->beginTransaction();
try {
    madokmukto_media_restore($pdo, $publishedId);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}
$restoredStatus = (string) $pdo->query("SELECT status FROM media_gallery WHERE id={$publishedId}")->fetchColumn();
$restoredTrashCount = (int) $pdo->query("SELECT COUNT(*) FROM media_gallery_trash WHERE media_id={$publishedId}")->fetchColumn();
if ($restoredStatus !== 'draft' || $restoredTrashCount !== 0) {
    throw new RuntimeException('Restore did not remove the trash marker and safely return media as draft.');
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE media_gallery SET status='published' WHERE id=?")->execute([$draftId]);
    madokmukto_media_sync_homepage_usage($pdo, $draftId, 'published');
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}
$expectInvalid(
    static function () use ($pdo, $draftId, $adminId): void {
        $pdo->beginTransaction();
        try {
            madokmukto_media_trash($pdo, $draftId, $adminId);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    },
    'Media with a newly registered usage reference was allowed into trash.'
);

$pdo->prepare("INSERT INTO media_gallery_usage(media_id,usage_type,usage_key) VALUES(?, 'test_module', 'fixture-1')")->execute([$draftId]);
$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE media_gallery SET status='archived' WHERE id=?")->execute([$draftId]);
    madokmukto_media_sync_homepage_usage($pdo, $draftId, 'archived');
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}
$expectInvalid(
    static function () use ($pdo, $draftId, $adminId): void {
        $pdo->beginTransaction();
        try {
            madokmukto_media_trash($pdo, $draftId, $adminId);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    },
    'Media referenced by a non-homepage module was allowed into trash.'
);

echo "PASS: Migration 027 fresh apply/replay, legacy usage backfill, usage-aware trash protection, preserved file path, safe draft restore and cross-module usage protection.\\n";
