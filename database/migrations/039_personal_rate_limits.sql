-- Personal Account-only rate-limit storage.
-- Apply only to the dedicated Personal Account database.
CREATE TABLE IF NOT EXISTS personal_rate_limits (
    key_hash CHAR(64) NOT NULL,
    window_started_at DATETIME NOT NULL,
    request_count INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (key_hash),
    KEY idx_personal_rate_limits_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
