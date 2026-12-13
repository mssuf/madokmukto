CREATE TABLE IF NOT EXISTS visitor_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_hash CHAR(64) NOT NULL,
    page_path VARCHAR(255) NOT NULL,
    visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_visitor_events_visited (visited_at),
    KEY idx_visitor_events_page_date (page_path, visited_at),
    KEY idx_visitor_events_visitor_date (visitor_hash, visited_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visitor_sessions (
    visitor_hash CHAR(64) NOT NULL,
    first_seen DATETIME NOT NULL,
    last_seen DATETIME NOT NULL,
    last_path VARCHAR(255) NOT NULL,
    page_views INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (visitor_hash),
    KEY idx_visitor_sessions_last_seen (last_seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
