-- Central workflow task register. Additive only; never run automatically in production.
-- Apply only after verified backup/restore evidence and explicit G3 approval.
CREATE TABLE IF NOT EXISTS workflow_tasks (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, task_key VARCHAR(40) NOT NULL, department_code VARCHAR(12) NOT NULL,
 title VARCHAR(200) NOT NULL, description TEXT NULL, owner_role VARCHAR(100) NOT NULL,
 priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
 status ENUM('backlog','ready','in_progress','blocked','in_review','approved','done','cancelled') NOT NULL DEFAULT 'backlog',
 approval_gate ENUM('G1','G2','G3','G4','G5') NOT NULL DEFAULT 'G1', due_date DATE NULL,
 created_by BIGINT UNSIGNED NULL, updated_by BIGINT UNSIGNED NULL, approved_by BIGINT UNSIGNED NULL, approved_at DATETIME NULL,
 evidence_url VARCHAR(500) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_workflow_task_key (task_key),
 KEY idx_workflow_department_status (department_code,status), KEY idx_workflow_due_status (due_date,status),
 CONSTRAINT fk_workflow_task_created_by FOREIGN KEY (created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_workflow_task_updated_by FOREIGN KEY (updated_by) REFERENCES admin_users(id) ON DELETE SET NULL,
 CONSTRAINT fk_workflow_task_approved_by FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS workflow_task_dependencies (
 task_id BIGINT UNSIGNED NOT NULL, depends_on_task_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (task_id,depends_on_task_id),
 KEY idx_workflow_dependency_parent (depends_on_task_id),
 CONSTRAINT fk_workflow_dependency_task FOREIGN KEY (task_id) REFERENCES workflow_tasks(id) ON DELETE CASCADE,
 CONSTRAINT fk_workflow_dependency_parent FOREIGN KEY (depends_on_task_id) REFERENCES workflow_tasks(id) ON DELETE RESTRICT,
 CONSTRAINT chk_workflow_no_self_dependency CHECK (task_id <> depends_on_task_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS workflow_task_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, task_id BIGINT UNSIGNED NOT NULL, admin_user_id BIGINT UNSIGNED NULL,
 event_type VARCHAR(40) NOT NULL, from_status VARCHAR(20) NULL, to_status VARCHAR(20) NULL, note VARCHAR(1000) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id), KEY idx_workflow_events_task (task_id,created_at),
 CONSTRAINT fk_workflow_event_task FOREIGN KEY (task_id) REFERENCES workflow_tasks(id) ON DELETE CASCADE,
 CONSTRAINT fk_workflow_event_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
