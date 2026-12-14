-- Migration 030: isolated locality source import preview.
-- Candidate rows remain outside community_localities until separately reviewed and approved.
CREATE TABLE IF NOT EXISTS locality_import_batches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  source_publisher VARCHAR(180) NOT NULL,
  source_dataset VARCHAR(180) NOT NULL,
  dataset_version VARCHAR(40) NOT NULL,
  source_url VARCHAR(500) NOT NULL,
  license_status ENUM('unknown','review_required','internal_preview_only','redistribution_approved','restricted') NOT NULL DEFAULT 'unknown',
  file_sha256 CHAR(64) NOT NULL,
  total_records INT UNSIGNED NOT NULL DEFAULT 0,
  valid_records INT UNSIGNED NOT NULL DEFAULT 0,
  warning_records INT UNSIGNED NOT NULL DEFAULT 0,
  duplicate_records INT UNSIGNED NOT NULL DEFAULT 0,
  invalid_records INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('preview','reviewed','rejected','imported','failed') NOT NULL DEFAULT 'preview',
  created_by BIGINT UNSIGNED NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  review_note VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_locality_import_status_created (status, created_at),
  KEY idx_locality_import_source_version (source_publisher, source_dataset, dataset_version),
  KEY idx_locality_import_hash (file_sha256)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS locality_import_candidates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id BIGINT UNSIGNED NOT NULL,
  source_record_key VARCHAR(190) NOT NULL,
  locality_type VARCHAR(40) NOT NULL,
  name_bn VARCHAR(180) NULL,
  name_en VARCHAR(180) NULL,
  source_code VARCHAR(120) NULL,
  parent_source_key VARCHAR(190) NULL,
  normalized_name VARCHAR(190) NOT NULL,
  validation_status ENUM('pending','valid','warning','invalid','duplicate_batch','duplicate_existing') NOT NULL DEFAULT 'pending',
  matched_locality_id BIGINT UNSIGNED NULL,
  validation_message VARCHAR(500) NULL,
  raw_payload_json LONGTEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_locality_import_candidate_key (batch_id, source_record_key),
  KEY idx_locality_import_candidate_status (batch_id, validation_status, id),
  KEY idx_locality_import_candidate_parent (batch_id, parent_source_key),
  KEY idx_locality_import_candidate_match (locality_type, normalized_name),
  CONSTRAINT fk_locality_import_candidate_batch FOREIGN KEY (batch_id)
    REFERENCES locality_import_batches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
