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
  'SET @migration_010_noop = 1'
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
  'SET @migration_010_noop = 1'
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
  'SET @migration_010_noop = 1'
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
  'SET @migration_010_noop = 1'
);
PREPARE stmt_source_checked_on FROM @sql_source_checked_on;
EXECUTE stmt_source_checked_on;
DEALLOCATE PREPARE stmt_source_checked_on;

-- Backfill only missing source metadata. Replaying this migration must not
-- overwrite operator-curated provenance, verification decisions, or review dates.
-- A parent_id relationship alone is not documentary proof of a village-to-ward link.
UPDATE community_localities l
LEFT JOIN community_localities p ON p.id=l.parent_id
SET
  l.source_title = CASE
    WHEN l.source_title IS NULL OR TRIM(l.source_title) = '' THEN
      CASE
        WHEN l.locality_type IN ('union','municipality') THEN 'Official administrative directory / DPHE GEO Code reference'
        WHEN l.locality_type='village' THEN 'DPHE GEO Code Based Water Point Identification System: Mymensingh District (June 2018)'
        WHEN l.locality_type='ward' THEN 'Administrative ward directory; local-body confirmation required'
        ELSE 'Locality registry'
      END
    ELSE l.source_title
  END,
  l.source_url = CASE
    WHEN l.source_url IS NULL OR TRIM(l.source_url) = '' THEN
      CASE
        WHEN l.locality_type IN ('union','municipality','village') THEN 'https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-dphe/2024/12/94642041f2e8415da4f09cf3455d7c98.pdf'
        ELSE NULL
      END
    ELSE l.source_url
  END,
  l.relationship_status = CASE
    WHEN l.relationship_status IS NULL OR l.relationship_status='pending' THEN
      CASE
        WHEN l.locality_type IN ('union','municipality') THEN 'not_applicable'
        WHEN l.locality_type='village' AND p.locality_type IN ('union','municipality') THEN 'unverified'
        -- A village nested under a ward is not automatically verified by the parent link.
        ELSE 'pending'
      END
    ELSE l.relationship_status
  END;

-- source_checked_on is intentionally never populated or cleared by this migration.
-- Keep source spellings intact; Bangla names are added only after documentary/local verification.
