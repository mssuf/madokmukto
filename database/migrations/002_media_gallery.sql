-- Migration 002: media gallery
-- Import this file in phpMyAdmin after selecting the Madokmukto database.
CREATE TABLE IF NOT EXISTS media_gallery (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 title_bn VARCHAR(255) NOT NULL,
 title_en VARCHAR(255) NULL,
 file_path VARCHAR(500) NOT NULL,
 alt_text VARCHAR(255) NULL,
 media_type ENUM('image') NOT NULL DEFAULT 'image',
 status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
 uploaded_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 KEY idx_gallery_status_date(status,created_at),
 CONSTRAINT fk_gallery_admin FOREIGN KEY(uploaded_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
