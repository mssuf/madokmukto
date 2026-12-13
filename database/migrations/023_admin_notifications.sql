CREATE TABLE IF NOT EXISTS admin_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_admin_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    priority ENUM('info','warning','urgent') NOT NULL DEFAULT 'info',
    read_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_notifications_recipient_read (recipient_admin_id, read_at, created_at),
    CONSTRAINT fk_admin_notification_recipient FOREIGN KEY (recipient_admin_id) REFERENCES admin_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_admin_notification_creator FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
