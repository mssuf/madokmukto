-- Migration 038: Personal finance statement balance reconciliation snapshots.
-- Apply only after approved backup/restore validation and migrations 035-037.
CREATE TABLE IF NOT EXISTS personal_finance_reconciliations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 statement_date DATE NOT NULL,
 statement_balance DECIMAL(18,2) NOT NULL,
 ledger_balance DECIMAL(18,2) NOT NULL,
 difference_amount DECIMAL(18,2) NOT NULL,
 status ENUM('balanced','difference') NOT NULL,
 notes VARCHAR(500) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_pfr_account_statement_date (account_id,statement_date),
 KEY idx_pfr_owner_book_date (personal_user_id,book_id,statement_date),
 CONSTRAINT fk_pfr_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfr_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfr_account FOREIGN KEY (account_id) REFERENCES personal_finance_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
