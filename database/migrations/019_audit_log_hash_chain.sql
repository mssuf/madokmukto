-- Append-only integrity metadata for audit_logs (migration 019).
-- The original audit_logs rows remain intact; existing rows are chained on the
-- first required audit write after this migration is applied.
CREATE TABLE IF NOT EXISTS audit_log_chain (
    audit_log_id BIGINT UNSIGNED NOT NULL,
    previous_hash CHAR(64) NOT NULL,
    entry_hash CHAR(64) NOT NULL,
    chained_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (audit_log_id),
    UNIQUE KEY uq_audit_chain_entry_hash (entry_hash),
    CONSTRAINT fk_audit_chain_log FOREIGN KEY (audit_log_id)
        REFERENCES audit_logs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_chain_state (
    id TINYINT UNSIGNED NOT NULL,
    last_audit_log_id BIGINT UNSIGNED NULL,
    last_hash CHAR(64) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_audit_chain_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO audit_chain_state (id, last_audit_log_id, last_hash)
VALUES (1, NULL, NULL);
