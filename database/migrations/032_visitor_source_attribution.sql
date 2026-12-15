-- Add privacy-minimized acquisition attribution to visitor page-view events.
-- Historical rows remain NULL; no source is fabricated for visits before this migration.
ALTER TABLE visitor_events
    ADD COLUMN source_type VARCHAR(20) NULL AFTER page_path,
    ADD COLUMN source_name VARCHAR(120) NULL AFTER source_type,
    ADD COLUMN source_medium VARCHAR(40) NULL AFTER source_name,
    ADD KEY idx_visitor_events_source_date (source_type, visited_at);
