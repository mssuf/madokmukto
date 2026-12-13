CREATE TABLE IF NOT EXISTS departments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name_bn VARCHAR(180) NOT NULL,
    name_en VARCHAR(180) NULL,
    department_code VARCHAR(40) NOT NULL,
    description TEXT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_departments_code (department_code),
    KEY idx_departments_status (status),
    CONSTRAINT fk_departments_admin FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS committee_members (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name_bn VARCHAR(180) NOT NULL,
    name_en VARCHAR(180) NULL,
    designation_bn VARCHAR(180) NOT NULL,
    designation_en VARCHAR(180) NULL,
    department_id BIGINT UNSIGNED NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    term_start DATE NULL,
    term_end DATE NULL,
    sort_order INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_committee_status_order (status, sort_order, id),
    KEY idx_committee_department (department_id),
    CONSTRAINT fk_committee_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    CONSTRAINT fk_committee_admin FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
