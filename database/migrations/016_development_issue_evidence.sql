CREATE TABLE IF NOT EXISTS development_issue_evidence (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    development_issue_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    storage_name VARCHAR(70) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    sha256 CHAR(64) NOT NULL,
    uploaded_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_issue_evidence_storage (storage_name),
    KEY idx_issue_evidence_issue_date (development_issue_id, created_at),
    KEY idx_issue_evidence_actor (uploaded_by),
    CONSTRAINT fk_issue_evidence_issue FOREIGN KEY (development_issue_id) REFERENCES development_issues(id) ON DELETE CASCADE,
    CONSTRAINT fk_issue_evidence_actor FOREIGN KEY (uploaded_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
