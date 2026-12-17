-- Migration 034: central Website Registry (additive only).
-- Target: central control-plane database. Do not execute against Production in Phase 1B.
-- MySQL 5.7+ / InnoDB / utf8mb4. Re-runnable via CREATE TABLE IF NOT EXISTS.
-- Secrets, DSNs, passwords, FTP credentials and arbitrary filesystem paths are excluded.

CREATE TABLE IF NOT EXISTS websites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    website_code VARCHAR(64) NOT NULL,
    display_name VARCHAR(180) NOT NULL,
    environment ENUM('production','development','staging') NOT NULL,
    lifecycle_status ENUM('pending_setup','provisioning','active','suspended','archived') NOT NULL DEFAULT 'pending_setup',
    document_root_ref VARCHAR(120) NULL,
    database_profile_key VARCHAR(100) NULL,
    deployment_environment VARCHAR(100) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_websites_code (website_code),
    KEY idx_websites_status_environment (lifecycle_status, environment),
    CONSTRAINT fk_websites_created_by FOREIGN KEY (created_by)
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS website_domains (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    website_id BIGINT UNSIGNED NOT NULL,
    hostname VARCHAR(253) NOT NULL,
    domain_role ENUM('primary','subdomain','alias') NOT NULL DEFAULT 'subdomain',
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    verification_status ENUM('pending','verified','failed') NOT NULL DEFAULT 'pending',
    ssl_status ENUM('unknown','pending','active','invalid') NOT NULL DEFAULT 'unknown',
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_website_domains_hostname (hostname),
    KEY idx_website_domains_lookup (hostname, verification_status),
    KEY idx_website_domains_website (website_id, is_primary),
    CONSTRAINT fk_website_domains_website FOREIGN KEY (website_id)
        REFERENCES websites(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS website_admin_access (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    website_id BIGINT UNSIGNED NOT NULL,
    admin_user_id BIGINT UNSIGNED NOT NULL,
    access_level ENUM('view','operate','manage') NOT NULL DEFAULT 'view',
    granted_by BIGINT UNSIGNED NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_website_admin_access_pair (website_id, admin_user_id),
    KEY idx_website_admin_access_admin (admin_user_id, revoked_at),
    CONSTRAINT fk_website_access_website FOREIGN KEY (website_id)
        REFERENCES websites(id) ON DELETE RESTRICT,
    CONSTRAINT fk_website_access_admin FOREIGN KEY (admin_user_id)
        REFERENCES admin_users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_website_access_granted_by FOREIGN KEY (granted_by)
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS website_database_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    website_id BIGINT UNSIGNED NOT NULL,
    profile_key VARCHAR(100) NOT NULL,
    driver VARCHAR(30) NOT NULL DEFAULT 'mysql',
    profile_status ENUM('pending','verified','disabled') NOT NULL DEFAULT 'pending',
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_website_database_profile_key (profile_key),
    UNIQUE KEY uq_website_database_profile_website (website_id),
    CONSTRAINT fk_website_db_profile_website FOREIGN KEY (website_id)
        REFERENCES websites(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS website_deployments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    website_id BIGINT UNSIGNED NOT NULL,
    git_ref VARCHAR(255) NOT NULL,
    commit_sha CHAR(40) NOT NULL,
    workflow_run_id VARCHAR(80) NULL,
    target_key VARCHAR(100) NOT NULL,
    deployment_status ENUM('queued','running','succeeded','failed','cancelled','rolled_back') NOT NULL DEFAULT 'queued',
    verification_summary TEXT NULL,
    started_at DATETIME NULL,
    finished_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_website_deployments_history (website_id, created_at),
    KEY idx_website_deployments_commit (commit_sha),
    CONSTRAINT fk_website_deployments_website FOREIGN KEY (website_id)
        REFERENCES websites(id) ON DELETE RESTRICT,
    CONSTRAINT fk_website_deployments_actor FOREIGN KEY (created_by)
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
