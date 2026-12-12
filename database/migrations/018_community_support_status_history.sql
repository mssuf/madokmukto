-- Auditable status transitions for household support applications (migration 018).
CREATE TABLE IF NOT EXISTS community_support_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    support_record_id BIGINT UNSIGNED NOT NULL,
    from_status ENUM('identified','preparing','submitted','approved','received','not_eligible','closed') NULL,
    to_status ENUM('identified','preparing','submitted','approved','received','not_eligible','closed') NOT NULL,
    change_note VARCHAR(1000) NULL,
    changed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_support_status_history_record (support_record_id, created_at),
    KEY idx_support_status_history_actor (changed_by, created_at),
    CONSTRAINT fk_support_status_history_record FOREIGN KEY (support_record_id) REFERENCES community_support_records(id) ON DELETE CASCADE,
    CONSTRAINT fk_support_status_history_actor FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
