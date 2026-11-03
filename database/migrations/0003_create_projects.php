<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('projects')} (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name          VARCHAR(150) NOT NULL,
            slug          VARCHAR(160) NOT NULL,
            description   TEXT         NULL,
            type          ENUM('task','crm') NOT NULL DEFAULT 'task',
            currency      CHAR(3)      NOT NULL DEFAULT 'USD',
            color         CHAR(7)      NOT NULL DEFAULT '#3B82F6',
            is_archived   TINYINT(1)   NOT NULL DEFAULT 0,
            owner_id      INT UNSIGNED NOT NULL,
            created_at    DATETIME     NOT NULL,
            updated_at    DATETIME     NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_projects_slug (slug),
            KEY idx_projects_owner (owner_id),
            KEY idx_projects_type (type),
            CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES {$this->t('users')}(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('projects')}");
    }
};
