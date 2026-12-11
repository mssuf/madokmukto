-- Semi-automatic bKash/Nagad donations; no merchant API or credentials.
CREATE TABLE IF NOT EXISTS donation_payment_channels (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider ENUM('bkash','nagad') NOT NULL,
  account_type ENUM('personal','agent') NOT NULL DEFAULT 'personal',
  account_number VARCHAR(30) NOT NULL,
  instructions VARCHAR(500) NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_donation_channel_provider (provider),
  CONSTRAINT fk_donation_channel_admin FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS donation_payment_submissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  donor_name VARCHAR(180) NOT NULL,
  donor_phone VARCHAR(30) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  purpose VARCHAR(255) NULL,
  provider ENUM('bkash','nagad') NOT NULL,
  account_type ENUM('personal','agent') NOT NULL,
  transaction_id VARCHAR(100) NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(1000) NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  donation_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_donation_submission_txid (provider, transaction_id),
  UNIQUE KEY uq_donation_submission_donation (donation_id),
  KEY idx_donation_submission_status (status, created_at),
  CONSTRAINT fk_donation_submission_admin FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
