<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('project_members')} (
            project_id  INT UNSIGNED NOT NULL,
            user_id     INT UNSIGNED NOT NULL,
            role        ENUM('collaborator','viewer') NULL,
            added_by    INT UNSIGNED NULL,
            created_at  DATETIME     NOT NULL,
            PRIMARY KEY (project_id, user_id),
            KEY idx_pm_user (user_id),
            CONSTRAINT fk_pm_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_pm_user    FOREIGN KEY (user_id)    REFERENCES {$this->t('users')}(id)    ON DELETE CASCADE,
            CONSTRAINT fk_pm_added   FOREIGN KEY (added_by)   REFERENCES {$this->t('users')}(id)    ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('project_members')}");
    }
};
