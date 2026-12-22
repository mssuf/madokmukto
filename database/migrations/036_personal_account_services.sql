-- Migration 036: personal account recovery, security history and notifications.
-- Additive only; apply after Migration 035 in an approved isolated release.
CREATE TABLE IF NOT EXISTS personal_password_resets (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL,
 expires_at DATETIME NOT NULL,
 consumed_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_personal_password_reset_token (token_hash),
 KEY idx_personal_password_reset_user (personal_user_id, expires_at),
 CONSTRAINT fk_personal_password_reset_user FOREIGN KEY (personal_user_id)
   REFERENCES personal_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_security_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(40) NOT NULL,
 event_summary VARCHAR(190) NOT NULL,
 ip_hash CHAR(64) NULL,
 user_agent_hash CHAR(64) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_personal_security_user_created (personal_user_id, created_at),
 CONSTRAINT fk_personal_security_user FOREIGN KEY (personal_user_id)
   REFERENCES personal_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_notifications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 personal_user_id BIGINT UNSIGNED NOT NULL,
 notification_type VARCHAR(40) NOT NULL DEFAULT 'general',
 title VARCHAR(160) NOT NULL,
 message VARCHAR(1000) NOT NULL,
 read_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_personal_notifications_user_created (personal_user_id, created_at),
 KEY idx_personal_notifications_unread (personal_user_id, read_at, created_at),
 CONSTRAINT fk_personal_notifications_user FOREIGN KEY (personal_user_id)
   REFERENCES personal_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
