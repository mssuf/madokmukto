-- Migration 037: Personal Finance multi-book accounting foundation.
-- Apply only after approved backup/restore validation and migrations 035/036.
-- All records are owner- and book-scoped. Amounts are stored in BDT-compatible
-- DECIMAL values; journal lines provide double-entry accounting.
CREATE TABLE IF NOT EXISTS personal_finance_books (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_name VARCHAR(120) NOT NULL,
 book_type ENUM('personal','family','business','property','project','custom') NOT NULL DEFAULT 'personal',
 currency CHAR(3) NOT NULL DEFAULT 'BDT',
 timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Dhaka',
 description VARCHAR(500) NULL,
 is_default TINYINT(1) NOT NULL DEFAULT 0,
 is_archived TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfb_owner_archived (personal_user_id,is_archived,created_at),
 CONSTRAINT fk_pfb_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_accounts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 account_code VARCHAR(24) NOT NULL,
 account_name VARCHAR(120) NOT NULL,
 account_type ENUM('asset','liability','equity','income','expense') NOT NULL,
 normal_balance ENUM('debit','credit') NOT NULL,
 parent_account_id BIGINT UNSIGNED NULL,
 opening_balance DECIMAL(18,2) NOT NULL DEFAULT 0.00,
 is_system TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_pfa_book_code (book_id,account_code),
 KEY idx_pfa_owner_book_type (personal_user_id,book_id,account_type,is_active),
 CONSTRAINT fk_pfa_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfa_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfa_parent FOREIGN KEY (parent_account_id) REFERENCES personal_finance_accounts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_categories (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 category_name VARCHAR(100) NOT NULL,
 category_type ENUM('income','expense','transfer','other') NOT NULL,
 parent_category_id BIGINT UNSIGNED NULL,
 is_system TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_pfc_book_name_type (book_id,category_name,category_type),
 KEY idx_pfc_owner_book (personal_user_id,book_id,category_type),
 CONSTRAINT fk_pfc_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfc_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfc_parent FOREIGN KEY (parent_category_id) REFERENCES personal_finance_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_transactions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NULL,
 transaction_type ENUM('income','expense','transfer','opening','adjustment','loan','repayment','asset_purchase','asset_sale','savings') NOT NULL,
 reference_no VARCHAR(64) NULL,
 description VARCHAR(500) NOT NULL,
 transaction_date DATE NOT NULL,
 amount DECIMAL(18,2) NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'BDT',
 status ENUM('draft','posted','void') NOT NULL DEFAULT 'posted',
 attachment_path VARCHAR(500) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 posted_at DATETIME NULL,
 voided_at DATETIME NULL,
 PRIMARY KEY (id),
 KEY idx_pft_owner_book_date (personal_user_id,book_id,transaction_date,id),
 KEY idx_pft_owner_book_type (personal_user_id,book_id,transaction_type,status),
 KEY idx_pft_reference (book_id,reference_no),
 CONSTRAINT fk_pft_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pft_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pft_category FOREIGN KEY (category_id) REFERENCES personal_finance_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_journal_lines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 transaction_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 line_description VARCHAR(255) NULL,
 debit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
 credit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfjl_owner_book_account (personal_user_id,book_id,account_id),
 KEY idx_pfjl_transaction (transaction_id),
 CONSTRAINT fk_pfjl_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfjl_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfjl_transaction FOREIGN KEY (transaction_id) REFERENCES personal_finance_transactions(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfjl_account FOREIGN KEY (account_id) REFERENCES personal_finance_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_budgets (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NOT NULL,
 budget_name VARCHAR(120) NOT NULL,
 amount DECIMAL(18,2) NOT NULL,
 period_type ENUM('monthly','quarterly','yearly','custom') NOT NULL DEFAULT 'monthly',
 starts_on DATE NOT NULL,
 ends_on DATE NOT NULL,
 alert_percent TINYINT UNSIGNED NOT NULL DEFAULT 80,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfbu_owner_book_period (personal_user_id,book_id,starts_on,ends_on,is_active),
 CONSTRAINT fk_pfbu_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfbu_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfbu_category FOREIGN KEY (category_id) REFERENCES personal_finance_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_assets (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 asset_name VARCHAR(160) NOT NULL,
 asset_type VARCHAR(60) NOT NULL,
 purchase_date DATE NULL,
 purchase_value DECIMAL(18,2) NOT NULL DEFAULT 0.00,
 current_value DECIMAL(18,2) NOT NULL DEFAULT 0.00,
 notes TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfas_owner_book (personal_user_id,book_id),
 CONSTRAINT fk_pfas_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfas_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_liabilities (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 liability_name VARCHAR(160) NOT NULL,
 liability_type VARCHAR(60) NOT NULL,
 lender_name VARCHAR(160) NULL,
 principal_amount DECIMAL(18,2) NOT NULL,
 outstanding_amount DECIMAL(18,2) NOT NULL,
 interest_rate DECIMAL(7,4) NOT NULL DEFAULT 0.0000,
 due_date DATE NULL,
 notes TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfli_owner_book_due (personal_user_id,book_id,due_date),
 CONSTRAINT fk_pfli_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfli_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_savings_goals (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 goal_name VARCHAR(160) NOT NULL,
 target_amount DECIMAL(18,2) NOT NULL,
 current_amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
 target_date DATE NULL,
 status ENUM('active','completed','paused','cancelled') NOT NULL DEFAULT 'active',
 notes VARCHAR(500) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfsg_owner_book_status (personal_user_id,book_id,status),
 CONSTRAINT fk_pfsg_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfsg_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_finance_bills (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 book_id BIGINT UNSIGNED NOT NULL,
 bill_name VARCHAR(160) NOT NULL,
 bill_type VARCHAR(60) NOT NULL,
 amount DECIMAL(18,2) NOT NULL,
 due_date DATE NOT NULL,
 recurrence ENUM('none','monthly','quarterly','yearly') NOT NULL DEFAULT 'none',
 status ENUM('due','paid','overdue','cancelled') NOT NULL DEFAULT 'due',
 paid_at DATETIME NULL,
 paid_transaction_id BIGINT UNSIGNED NULL,
 notes VARCHAR(500) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_pfbi_owner_book_due (personal_user_id,book_id,status,due_date),
 CONSTRAINT fk_pfbi_user FOREIGN KEY (personal_user_id) REFERENCES personal_users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfbi_book FOREIGN KEY (book_id) REFERENCES personal_finance_books(id) ON DELETE CASCADE,
 CONSTRAINT fk_pfbi_paid_transaction FOREIGN KEY (paid_transaction_id) REFERENCES personal_finance_transactions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
