<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('crm_interactions')} (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id      INT UNSIGNED NOT NULL,
            user_id      INT UNSIGNED NULL,
            type         ENUM('call','email','meeting','note','other') NOT NULL DEFAULT 'note',
            subject      VARCHAR(200) NULL,
            body         TEXT         NULL,
            outcome      ENUM('positive','neutral','negative') NULL,
            duration_min SMALLINT UNSIGNED NULL,
            occurred_at  DATETIME     NOT NULL,
            next_action  VARCHAR(200) NULL,
            next_action_at DATETIME  NULL,
            created_at   DATETIME     NOT NULL,
            updated_at   DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_inter_task (task_id, occurred_at),
            KEY idx_inter_next (next_action_at),
            CONSTRAINT fk_inter_task FOREIGN KEY (task_id) REFERENCES {$this->t('tasks')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_inter_user FOREIGN KEY (user_id) REFERENCES {$this->t('users')}(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('crm_interactions')}");
    }
};
