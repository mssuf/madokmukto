-- Migration 028: Backup inventory and isolated restore-test evidence.
-- This migration stores operator-entered metadata only. It does not create, copy,
-- download, encrypt, delete, or restore backup archives.
CREATE TABLE IF NOT EXISTS backup_operations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    backup_type ENUM('full','database','files') NOT NULL,
    storage_location ENUM('hosting_control_panel','encrypted_offsite','other_private') NOT NULL,
    includes_database TINYINT(1) NOT NULL DEFAULT 0,
    includes_application_files TINYINT(1) NOT NULL DEFAULT 0,
    includes_uploads TINYINT(1) NOT NULL DEFAULT 0,
    includes_private_evidence TINYINT(1) NOT NULL DEFAULT 0,
    includes_server_config TINYINT(1) NOT NULL DEFAULT 0,
    is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
    is_offsite TINYINT(1) NOT NULL DEFAULT 0,
    archive_size_bytes BIGINT UNSIGNED NULL,
    checksum_sha256 CHAR(64) NULL,
    completed_at DATETIME NOT NULL,
    retention_until DATE NULL,
    status ENUM('recorded','verified','failed') NOT NULL DEFAULT 'recorded',
    operator_notes VARCHAR(1000) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_backup_operations_status (status, completed_at),
    KEY idx_backup_operations_retention (retention_until),
    CONSTRAINT fk_backup_operations_admin FOREIGN KEY (created_by)
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_restore_tests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    backup_id BIGINT UNSIGNED NOT NULL,
    environment_type ENUM('isolated_staging') NOT NULL DEFAULT 'isolated_staging',
    result ENUM('passed','failed') NOT NULL,
    tested_at DATETIME NOT NULL,
    test_summary VARCHAR(1000) NOT NULL,
    tested_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_backup_restore_tests_backup (backup_id, tested_at),
    CONSTRAINT fk_backup_restore_tests_backup FOREIGN KEY (backup_id)
        REFERENCES backup_operations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_backup_restore_tests_admin FOREIGN KEY (tested_by)
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
