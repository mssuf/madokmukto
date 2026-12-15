-- Store only coarse location labels resolved from a local DB-IP Lite database.
-- The visitor IP is never stored. Historical events remain location-unknown.
CREATE TABLE IF NOT EXISTS visitor_event_locations (
    event_id BIGINT UNSIGNED NOT NULL,
    country_code CHAR(2) NOT NULL,
    region_name VARCHAR(120) NOT NULL DEFAULT '',
    city_name VARCHAR(120) NOT NULL DEFAULT '',
    geo_source VARCHAR(32) NOT NULL DEFAULT 'dbip-lite',
    database_version CHAR(7) NOT NULL DEFAULT '',
    PRIMARY KEY (event_id),
    KEY idx_visitor_locations_region_city (region_name, city_name),
    CONSTRAINT fk_visitor_event_locations_event
        FOREIGN KEY (event_id) REFERENCES visitor_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
