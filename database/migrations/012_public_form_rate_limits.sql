-- Migration 012: persistent privacy-preserving rate limits for public forms.
-- The table stores a one-way IP hash, never the raw visitor IP address.
CREATE TABLE IF NOT EXISTS public_rate_limits (
  action_key VARCHAR(32) NOT NULL,
  bucket_hash CHAR(64) NOT NULL,
  window_started_at DATETIME NOT NULL,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (action_key, bucket_hash),
  KEY idx_public_rate_limits_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
