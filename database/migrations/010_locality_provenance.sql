-- Migration 010: locality provenance and relationship verification.
-- DPHE official gazetteer provides Gauripur locality names/codes (June 2018).
-- It does not establish ward links for every rural village. Keep those links explicitly unverified.
--
-- Each column is checked independently so this migration can recover from a partial
-- earlier run or from columns added manually before schema_migrations was recorded.
SET @has_source_title = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'source_title'
);
SET @sql_source_title = IF(
  @has_source_title = 0,
  'ALTER TABLE community_localities ADD COLUMN source_title VARCHAR(255) NULL AFTER code',
  'SELECT 1'
);
PREPARE stmt_source_title FROM @sql_source_title;
EXECUTE stmt_source_title;
DEALLOCATE PREPARE stmt_source_title;

SET @has_source_url = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'source_url'
);
SET @sql_source_url = IF(
  @has_source_url = 0,
  'ALTER TABLE community_localities ADD COLUMN source_url VARCHAR(500) NULL AFTER source_title',
  'SELECT 1'
);
PREPARE stmt_source_url FROM @sql_source_url;
EXECUTE stmt_source_url;
DEALLOCATE PREPARE stmt_source_url;

SET @has_relationship_status = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'relationship_status'
);
SET @sql_relationship_status = IF(
  @has_relationship_status = 0,
  'ALTER TABLE community_localities ADD COLUMN relationship_status ENUM(\'verified\',\'unverified\',\'pending\',\'not_applicable\') NOT NULL DEFAULT \'pending\' AFTER source_url',
  'SELECT 1'
);
PREPARE stmt_relationship_status FROM @sql_relationship_status;
EXECUTE stmt_relationship_status;
DEALLOCATE PREPARE stmt_relationship_status;

SET @has_source_checked_on = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'source_checked_on'
);
SET @sql_source_checked_on = IF(
  @has_source_checked_on = 0,
  'ALTER TABLE community_localities ADD COLUMN source_checked_on DATE NULL AFTER relationship_status',
  'SELECT 1'
);
PREPARE stmt_source_checked_on FROM @sql_source_checked_on;
EXECUTE stmt_source_checked_on;
DEALLOCATE PREPARE stmt_source_checked_on;

UPDATE community_localities l
LEFT JOIN community_localities p ON p.id=l.parent_id
SET
  l.source_title = CASE
    WHEN l.locality_type IN ('union','municipality') THEN 'Official administrative directory / DPHE GEO Code reference'
    WHEN l.locality_type='village' THEN 'DPHE GEO Code Based Water Point Identification System: Mymensingh District (June 2018)'
    WHEN l.locality_type='ward' THEN 'Administrative ward directory; local-body confirmation required'
    ELSE 'Locality registry'
  END,
  l.source_url = CASE
    WHEN l.locality_type IN ('union','municipality','village') THEN 'https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-dphe/2024/12/94642041f2e8415da4f09cf3455d7c98.pdf'
    ELSE NULL
  END,
  l.relationship_status = CASE
    WHEN l.locality_type='village' AND p.locality_type='ward' THEN 'verified'
    WHEN l.locality_type='village' AND p.locality_type IN ('union','municipality') THEN 'unverified'
    WHEN l.locality_type='ward' THEN 'pending'
    WHEN l.locality_type IN ('union','municipality') THEN 'not_applicable'
    ELSE 'pending'
  END,
  l.source_checked_on = NULL;

-- Keep source spellings intact; Bangla names are added only after documentary/local verification.
