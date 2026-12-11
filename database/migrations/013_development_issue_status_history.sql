CREATE TABLE IF NOT EXISTS development_issue_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    development_issue_id BIGINT UNSIGNED NOT NULL,
    from_status ENUM('reported','verified','submitted','in_progress','resolved','rejected') NOT NULL,
    to_status ENUM('reported','verified','submitted','in_progress','resolved','rejected') NOT NULL,
    status_note VARCHAR(1000) NULL,
    changed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_issue_status_history_issue_created (development_issue_id, created_at),
    KEY idx_issue_status_history_actor (changed_by),
    CONSTRAINT fk_issue_status_history_issue FOREIGN KEY (development_issue_id) REFERENCES development_issues(id) ON DELETE CASCADE,
    CONSTRAINT fk_issue_status_history_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
