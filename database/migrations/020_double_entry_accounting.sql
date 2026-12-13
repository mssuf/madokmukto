-- Double-entry accounting foundation. Legacy finance_transactions are preserved.
CREATE TABLE IF NOT EXISTS chart_of_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_code VARCHAR(24) NOT NULL,
  name_bn VARCHAR(180) NOT NULL,
  name_en VARCHAR(180) NULL,
  account_type ENUM('asset','liability','equity','income','expense') NOT NULL,
  parent_id BIGINT UNSIGNED NULL,
  is_group TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chart_account_code (account_code),
  KEY idx_chart_account_parent (parent_id),
  KEY idx_chart_account_type_active (account_type,is_active),
  CONSTRAINT fk_chart_account_parent FOREIGN KEY (parent_id) REFERENCES chart_of_accounts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_chart_account_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  voucher_no VARCHAR(48) NOT NULL,
  voucher_type ENUM('receipt','payment','journal','contra') NOT NULL DEFAULT 'journal',
  entry_date DATE NOT NULL,
  description VARCHAR(2000) NOT NULL,
  reference_no VARCHAR(120) NULL,
  status ENUM('pending','posted','rejected') NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED NOT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  review_note VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  posted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_journal_voucher_no (voucher_no),
  KEY idx_journal_date_status (entry_date,status),
  KEY idx_journal_creator (created_by,status),
  KEY idx_journal_reviewer (reviewed_by),
  CONSTRAINT fk_journal_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_journal_reviewer FOREIGN KEY (reviewed_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journal_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  journal_entry_id BIGINT UNSIGNED NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  line_description VARCHAR(500) NULL,
  debit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  credit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  line_no SMALLINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_journal_line_order (journal_entry_id,line_no),
  KEY idx_journal_line_account (account_id,journal_entry_id),
  CONSTRAINT fk_journal_line_entry FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE RESTRICT,
  CONSTRAINT fk_journal_line_account FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,is_group) VALUES
('1000','সম্পদ','Assets','asset',1),
('2000','দায়','Liabilities','liability',1),
('3000','তহবিল/মালিকানা স্বত্ব','Equity','equity',1),
('4000','আয়','Income','income',1),
('5000','ব্যয়','Expenses','expense',1);

INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '1100','হাতে নগদ','Cash in Hand','asset',id,0 FROM chart_of_accounts WHERE account_code='1000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '1200','ব্যাংক হিসাব','Bank Accounts','asset',id,0 FROM chart_of_accounts WHERE account_code='1000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '1300','মোবাইল আর্থিক সেবা','Mobile Financial Services','asset',id,0 FROM chart_of_accounts WHERE account_code='1000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '2100','প্রদেয় হিসাব','Accounts Payable','liability',id,0 FROM chart_of_accounts WHERE account_code='2000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '3100','সঞ্চিত তহবিল','Accumulated Fund','equity',id,0 FROM chart_of_accounts WHERE account_code='3000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '4100','অনুদান আয়','Donation Income','income',id,0 FROM chart_of_accounts WHERE account_code='4000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '4200','অন্যান্য আয়','Other Income','income',id,0 FROM chart_of_accounts WHERE account_code='4000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '5100','প্রকল্প ও কর্মসূচি ব্যয়','Program Expenses','expense',id,0 FROM chart_of_accounts WHERE account_code='5000';
INSERT IGNORE INTO chart_of_accounts (account_code,name_bn,name_en,account_type,parent_id,is_group)
SELECT '5200','প্রশাসনিক ব্যয়','Administrative Expenses','expense',id,0 FROM chart_of_accounts WHERE account_code='5000';
