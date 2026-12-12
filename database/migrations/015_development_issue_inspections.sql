CREATE TABLE IF NOT EXISTS development_issue_inspections (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    development_issue_id BIGINT UNSIGNED NOT NULL,
    inspected_on DATE NOT NULL,
    inspection_findings TEXT NOT NULL,
    recommended_action TEXT NULL,
    official_reference VARCHAR(180) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_issue_inspection_issue_date (development_issue_id, inspected_on),
    KEY idx_issue_inspection_actor (created_by),
    CONSTRAINT fk_issue_inspection_issue FOREIGN KEY (development_issue_id) REFERENCES development_issues(id) ON DELETE CASCADE,
    CONSTRAINT fk_issue_inspection_actor FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
