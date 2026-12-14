CREATE TABLE IF NOT EXISTS homepage_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    revision_no INT UNSIGNED NOT NULL,
    payload_json JSON NOT NULL,
    status ENUM('draft','approved','published') NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    published_at DATETIME NULL,
    source_revision_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_homepage_revision_no (revision_no),
    KEY idx_homepage_revision_status (status, created_at),
    KEY idx_homepage_revision_creator (created_by),
    CONSTRAINT fk_homepage_revision_creator FOREIGN KEY (created_by) REFERENCES admin_users(id),
    CONSTRAINT fk_homepage_revision_approver FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL,
    CONSTRAINT fk_homepage_revision_source FOREIGN KEY (source_revision_id) REFERENCES homepage_revisions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS homepage_publication (
    id TINYINT UNSIGNED NOT NULL,
    revision_id BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_homepage_publication_singleton CHECK (id = 1),
    CONSTRAINT fk_homepage_publication_revision FOREIGN KEY (revision_id) REFERENCES homepage_revisions(id) ON DELETE SET NULL,
    CONSTRAINT fk_homepage_publication_admin FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS homepage_publication_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    revision_id BIGINT UNSIGNED NOT NULL,
    previous_revision_id BIGINT UNSIGNED NULL,
    action ENUM('publish','rollback_publish') NOT NULL DEFAULT 'publish',
    actor_admin_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_homepage_publication_history_created (created_at),
    KEY idx_homepage_publication_history_revision (revision_id),
    CONSTRAINT fk_homepage_history_revision FOREIGN KEY (revision_id) REFERENCES homepage_revisions(id),
    CONSTRAINT fk_homepage_history_previous FOREIGN KEY (previous_revision_id) REFERENCES homepage_revisions(id) ON DELETE SET NULL,
    CONSTRAINT fk_homepage_history_actor FOREIGN KEY (actor_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO homepage_publication (id, revision_id, updated_by)
SELECT 1, NULL, NULL WHERE NOT EXISTS (SELECT 1 FROM homepage_publication WHERE id = 1);
