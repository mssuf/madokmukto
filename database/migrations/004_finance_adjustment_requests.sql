-- Finance adjustment approval workflow.
-- Idempotent: safe for fresh installs and manual re-application.
CREATE TABLE IF NOT EXISTS finance_adjustment_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    transaction_id BIGINT UNSIGNED NOT NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    original_type ENUM('income','expense') NOT NULL,
    original_category VARCHAR(120) NOT NULL,
    original_amount DECIMAL(12,2) NOT NULL,
    original_description TEXT NULL,
    original_date DATE NOT NULL,
    original_reference VARCHAR(100) NULL,
    proposed_type ENUM('income','expense') NOT NULL,
    proposed_category VARCHAR(120) NOT NULL,
    proposed_amount DECIMAL(12,2) NOT NULL,
    proposed_description TEXT NULL,
    proposed_date DATE NOT NULL,
    reason VARCHAR(2000) NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    review_note VARCHAR(2000) NULL,
    reversal_transaction_id BIGINT UNSIGNED NULL,
    replacement_transaction_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fin_adj_status (status, created_at),
    KEY idx_fin_adj_transaction (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
