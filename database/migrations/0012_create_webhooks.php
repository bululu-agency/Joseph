<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('webhooks')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id  INT UNSIGNED NULL,
            name        VARCHAR(100) NOT NULL,
            url         VARCHAR(500) NOT NULL,
            secret      VARCHAR(64)  NOT NULL,
            events      TEXT         NOT NULL,
            filters     TEXT         NULL,
            is_active   TINYINT(1)   NOT NULL DEFAULT 1,
            created_by  INT UNSIGNED NULL,
            created_at  DATETIME     NOT NULL,
            updated_at  DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_webhooks_project (project_id),
            KEY idx_webhooks_active (is_active),
            CONSTRAINT fk_webhooks_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_webhooks_creator FOREIGN KEY (created_by) REFERENCES {$this->t('users')}(id)    ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('webhooks')}");
    }
};
