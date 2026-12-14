-- Migration 029: nationwide administrative hierarchy and source provenance.
-- Additive to existing locality records. Existing IDs, names, and household/issue links remain intact.
ALTER TABLE community_localities
  MODIFY locality_type ENUM(
    'division','district','upazila','city_corporation',
    'municipality','union','ward','mouza','village','neighbourhood'
  ) NOT NULL;

SET @has_source_publisher = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name='source_publisher'
);
SET @sql_source_publisher = IF(
  @has_source_publisher=0,
  'ALTER TABLE community_localities ADD COLUMN source_publisher VARCHAR(180) NULL AFTER source_title',
  'SELECT 1'
);
PREPARE stmt_source_publisher FROM @sql_source_publisher;
EXECUTE stmt_source_publisher;
DEALLOCATE PREPARE stmt_source_publisher;

SET @has_source_record_key = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name='source_record_key'
);
SET @sql_source_record_key = IF(
  @has_source_record_key=0,
  'ALTER TABLE community_localities ADD COLUMN source_record_key VARCHAR(120) NULL AFTER source_publisher',
  'SELECT 1'
);
PREPARE stmt_source_record_key FROM @sql_source_record_key;
EXECUTE stmt_source_record_key;
DEALLOCATE PREPARE stmt_source_record_key;

SET @has_dataset_version = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name='dataset_version'
);
SET @sql_dataset_version = IF(
  @has_dataset_version=0,
  'ALTER TABLE community_localities ADD COLUMN dataset_version VARCHAR(40) NULL AFTER source_record_key',
  'SELECT 1'
);
PREPARE stmt_dataset_version FROM @sql_dataset_version;
EXECUTE stmt_dataset_version;
DEALLOCATE PREPARE stmt_dataset_version;

SET @has_verification_note = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name='verification_note'
);
SET @sql_verification_note = IF(
  @has_verification_note=0,
  'ALTER TABLE community_localities ADD COLUMN verification_note VARCHAR(500) NULL AFTER source_checked_on',
  'SELECT 1'
);
PREPARE stmt_verification_note FROM @sql_verification_note;
EXECUTE stmt_verification_note;
DEALLOCATE PREPARE stmt_verification_note;

SET @has_source_record_key_index = (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema=DATABASE() AND table_name='community_localities' AND index_name='uq_locality_source_record'
);
SET @sql_source_record_key_index = IF(
  @has_source_record_key_index=0,
  'ALTER TABLE community_localities ADD UNIQUE KEY uq_locality_source_record (source_publisher, source_record_key)',
  'SELECT 1'
);
PREPARE stmt_source_record_key_index FROM @sql_source_record_key_index;
EXECUTE stmt_source_record_key_index;
DEALLOCATE PREPARE stmt_source_record_key_index;
