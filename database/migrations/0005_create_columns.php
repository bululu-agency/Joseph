<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('columns')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id  INT UNSIGNED NOT NULL,
            name        VARCHAR(100) NOT NULL,
            color       CHAR(7)      NOT NULL DEFAULT '#9CA3AF',
            position    INT UNSIGNED NOT NULL DEFAULT 0,
            wip_limit   INT UNSIGNED NULL,
            wip_mode    ENUM('soft','hard') NOT NULL DEFAULT 'soft',
            is_done     TINYINT(1)   NOT NULL DEFAULT 0,
            crm_stage   ENUM('open','won','lost') NOT NULL DEFAULT 'open',
            created_at  DATETIME     NOT NULL,
            updated_at  DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_columns_project_pos (project_id, position),
            CONSTRAINT fk_columns_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('columns')}");
    }
};
