-- Migration 027: Media Library usage registry and reversible trash.
-- Additive only: existing media rows and files are preserved.
CREATE TABLE IF NOT EXISTS media_gallery_usage (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    media_id BIGINT UNSIGNED NOT NULL,
    usage_type VARCHAR(64) NOT NULL,
    usage_key VARCHAR(190) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_media_gallery_usage (media_id, usage_type, usage_key),
    KEY idx_media_gallery_usage_lookup (usage_type, usage_key),
    CONSTRAINT fk_media_gallery_usage_media FOREIGN KEY (media_id)
        REFERENCES media_gallery(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_gallery_trash (
    media_id BIGINT UNSIGNED NOT NULL,
    deleted_by BIGINT UNSIGNED NULL,
    original_status ENUM('draft','archived') NOT NULL DEFAULT 'archived',
    deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (media_id),
    KEY idx_media_gallery_trash_deleted_at (deleted_at),
    CONSTRAINT fk_media_gallery_trash_media FOREIGN KEY (media_id)
        REFERENCES media_gallery(id) ON DELETE CASCADE,
    CONSTRAINT fk_media_gallery_trash_admin FOREIGN KEY (deleted_by)
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Existing published gallery entries are treated as references by the public gallery feed.
INSERT INTO media_gallery_usage (media_id, usage_type, usage_key)
SELECT g.id, 'homepage_gallery', 'published-feed'
FROM media_gallery g
LEFT JOIN media_gallery_usage u
  ON u.media_id = g.id
 AND u.usage_type = 'homepage_gallery'
 AND u.usage_key = 'published-feed'
WHERE g.status = 'published'
  AND u.id IS NULL;
