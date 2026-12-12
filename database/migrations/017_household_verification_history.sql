-- Auditable household verification decisions and reviewer notes (migration 017).
CREATE TABLE IF NOT EXISTS household_verification_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    household_case_id BIGINT UNSIGNED NOT NULL,
    from_status ENUM('pending','verified','rejected','needs_review') NULL,
    to_status ENUM('pending','verified','rejected','needs_review') NOT NULL,
    review_note VARCHAR(1000) NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_household_verification_case (household_case_id, created_at),
    KEY idx_household_verification_reviewer (reviewed_by, created_at),
    CONSTRAINT fk_household_verification_case FOREIGN KEY (household_case_id) REFERENCES household_support_cases(id) ON DELETE CASCADE,
    CONSTRAINT fk_household_verification_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
