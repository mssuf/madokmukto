-- Migration 010: locality provenance and relationship verification.
-- DPHE official gazetteer provides Gauripur locality names/codes (June 2018).
-- It does not establish ward links for every rural village. Keep those links explicitly unverified.
ALTER TABLE community_localities
  ADD COLUMN source_title VARCHAR(255) NULL AFTER code,
  ADD COLUMN source_url VARCHAR(500) NULL AFTER source_title,
  ADD COLUMN relationship_status ENUM('verified','unverified','pending','not_applicable') NOT NULL DEFAULT 'pending' AFTER source_url,
  ADD COLUMN source_checked_on DATE NULL AFTER relationship_status;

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
    WHEN l.locality_type='village' THEN 'https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-dphe/2024/12/94642041f2e8415da4f09cf3455d7c98.pdf'
    ELSE NULL
  END,
  l.relationship_status = CASE
    WHEN l.locality_type='village' AND p.locality_type='ward' THEN 'verified'
    WHEN l.locality_type='village' AND p.locality_type IN ('union','municipality') THEN 'unverified'
    WHEN l.locality_type='ward' THEN 'pending'
    WHEN l.locality_type IN ('union','municipality') THEN 'not_applicable'
    ELSE 'pending'
  END,
  l.source_checked_on = CASE WHEN l.locality_type='village' THEN '2018-06-01' ELSE NULL END;

-- Keep source spellings intact; Bangla names are added only after documentary/local verification.
