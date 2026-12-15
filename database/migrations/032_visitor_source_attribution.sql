-- Separate attribution table keeps the original event schema and all existing analytics reads compatible.
-- Historical events intentionally have no attribution row. Their source remains unknown.
CREATE TABLE IF NOT EXISTS visitor_event_sources (
    event_id BIGINT UNSIGNED NOT NULL,
    source_type VARCHAR(20) NOT NULL,
    source_name VARCHAR(120) NOT NULL,
    source_medium VARCHAR(40) NOT NULL,
    PRIMARY KEY (event_id),
    KEY idx_visitor_event_sources_type (source_type, source_medium),
    CONSTRAINT fk_visitor_event_sources_event
        FOREIGN KEY (event_id) REFERENCES visitor_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
