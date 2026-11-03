<?php

declare(strict_types=1);

use Joseph\Database\Migration;

/**
 * Created WITHOUT the crm_contact_id foreign key — crm_contacts does not
 * exist yet. Migration 0010 adds that constraint once the table exists.
 */
return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('tasks')} (
            id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id      INT UNSIGNED NOT NULL,
            column_id       INT UNSIGNED NOT NULL,
            title           VARCHAR(255) NOT NULL,
            description     MEDIUMTEXT   NULL,
            position        INT          NOT NULL DEFAULT 0,
            priority        ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
            assignee_id     INT UNSIGNED NULL,
            creator_id      INT UNSIGNED NOT NULL,
            due_date        DATE         NULL,
            completed_at    DATETIME     NULL,
            crm_contact_id  INT UNSIGNED NULL,
            deal_value      DECIMAL(14,2) NULL,
            opportunity_cost DECIMAL(14,2) NULL,
            probability     TINYINT UNSIGNED NULL,
            expected_close  DATE         NULL,
            closed_at       DATETIME     NULL,
            created_at      DATETIME     NOT NULL,
            updated_at      DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_tasks_column_pos (column_id, position),
            KEY idx_tasks_project (project_id),
            KEY idx_tasks_assignee (assignee_id),
            KEY idx_tasks_contact (crm_contact_id),
            KEY idx_tasks_due (due_date),
            CONSTRAINT fk_tasks_project  FOREIGN KEY (project_id)  REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_tasks_column   FOREIGN KEY (column_id)   REFERENCES {$this->t('columns')}(id)  ON DELETE CASCADE,
            CONSTRAINT fk_tasks_assignee FOREIGN KEY (assignee_id) REFERENCES {$this->t('users')}(id)    ON DELETE SET NULL,
            CONSTRAINT fk_tasks_creator  FOREIGN KEY (creator_id)  REFERENCES {$this->t('users')}(id)    ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('tasks')}");
    }
};
