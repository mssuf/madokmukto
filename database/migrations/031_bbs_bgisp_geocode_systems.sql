-- Migration 031: preserve distinct national geocode systems and BBS administrative levels.
-- Existing locality IDs, codes, and linked community records are preserved.
ALTER TABLE community_localities
  MODIFY locality_type ENUM(
    'division','district','upazila','thana','metropolitan_thana',
    'city_corporation','municipality','union','ward','mouza','village','neighbourhood'
  ) NOT NULL;

SET @has_locality_code_system = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='community_localities' AND column_name='code_system'
);
SET @sql_locality_code_system = IF(
  @has_locality_code_system=0,
  'ALTER TABLE community_localities ADD COLUMN code_system VARCHAR(40) NULL AFTER code',
  'SELECT 1'
);
PREPARE stmt_locality_code_system FROM @sql_locality_code_system;
EXECUTE stmt_locality_code_system;
DEALLOCATE PREPARE stmt_locality_code_system;

SET @has_candidate_code_system = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema=DATABASE() AND table_name='locality_import_candidates' AND column_name='source_code_system'
);
SET @sql_candidate_code_system = IF(
  @has_candidate_code_system=0,
  'ALTER TABLE locality_import_candidates ADD COLUMN source_code_system VARCHAR(40) NULL AFTER source_code',
  'SELECT 1'
);
PREPARE stmt_candidate_code_system FROM @sql_candidate_code_system;
EXECUTE stmt_candidate_code_system;
DEALLOCATE PREPARE stmt_candidate_code_system;
