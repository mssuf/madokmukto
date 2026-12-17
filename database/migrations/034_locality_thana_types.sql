-- Migration 034: add metropolitan administrative locality types.
-- Idempotent and additive: preserves all existing ENUM members and locality rows.
SET @has_thana = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'community_localities'
    AND column_name = 'locality_type'
    AND FIND_IN_SET('thana', REPLACE(REPLACE(COLUMN_TYPE, 'enum(', ''), ')', '')) > 0
);
SET @has_metropolitan_thana = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'community_localities'
    AND column_name = 'locality_type'
    AND FIND_IN_SET('metropolitan_thana', REPLACE(REPLACE(COLUMN_TYPE, 'enum(', ''), ')', '')) > 0
);
SET @sql_locality_type = IF(
  @has_thana = 1 AND @has_metropolitan_thana = 1,
  'SET @migration_034_noop = 1',
  'ALTER TABLE community_localities MODIFY locality_type ENUM(\'division\',\'district\',\'upazila\',\'city_corporation\',\'municipality\',\'union\',\'thana\',\'metropolitan_thana\',\'ward\',\'mouza\',\'village\',\'neighbourhood\') NOT NULL'
);
PREPARE stmt_locality_type FROM @sql_locality_type;
EXECUTE stmt_locality_type;
DEALLOCATE PREPARE stmt_locality_type;

-- This migration intentionally does not rewrite parent_id, names, codes or provenance.
