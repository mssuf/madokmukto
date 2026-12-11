-- Migration 011: persist the manually selected ward independently from the village.
-- Safe for reruns: each ALTER runs only when ward_id is not already present.
SET @has_household_ward = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'household_support_cases' AND column_name = 'ward_id'
);
SET @sql_household_ward = IF(
  @has_household_ward = 0,
  'ALTER TABLE household_support_cases ADD COLUMN ward_id BIGINT UNSIGNED NULL AFTER locality_id, ADD KEY idx_household_ward_status (ward_id, verification_status), ADD CONSTRAINT fk_household_ward FOREIGN KEY (ward_id) REFERENCES community_localities(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE stmt_household_ward FROM @sql_household_ward;
EXECUTE stmt_household_ward;
DEALLOCATE PREPARE stmt_household_ward;

SET @has_issue_ward = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'development_issues' AND column_name = 'ward_id'
);
SET @sql_issue_ward = IF(
  @has_issue_ward = 0,
  'ALTER TABLE development_issues ADD COLUMN ward_id BIGINT UNSIGNED NULL AFTER locality_id, ADD KEY idx_issue_ward_status (ward_id, status), ADD CONSTRAINT fk_issue_ward FOREIGN KEY (ward_id) REFERENCES community_localities(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE stmt_issue_ward FROM @sql_issue_ward;
EXECUTE stmt_issue_ward;
DEALLOCATE PREPARE stmt_issue_ward;
