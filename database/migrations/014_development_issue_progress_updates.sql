CREATE TABLE IF NOT EXISTS development_issue_progress_updates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    development_issue_id BIGINT UNSIGNED NOT NULL,
    responsible_office VARCHAR(180) NOT NULL,
    progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    progress_note VARCHAR(2000) NOT NULL,
    next_review_date DATE NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_issue_progress_issue_created (development_issue_id, created_at),
    KEY idx_issue_progress_actor (updated_by),
    CONSTRAINT fk_issue_progress_issue FOREIGN KEY (development_issue_id) REFERENCES development_issues(id) ON DELETE CASCADE,
    CONSTRAINT fk_issue_progress_actor FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
