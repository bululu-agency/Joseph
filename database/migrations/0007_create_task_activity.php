<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $jsonType = $this->jsonType();
        $this->exec("CREATE TABLE {$this->t('task_activity')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id     INT UNSIGNED NOT NULL,
            actor_id    INT UNSIGNED NULL,
            type        VARCHAR(40)  NOT NULL,
            payload     {$jsonType}  NULL,
            created_at  DATETIME     NOT NULL,
            PRIMARY KEY (id),
            KEY idx_activity_task (task_id, created_at),
            CONSTRAINT fk_activity_task  FOREIGN KEY (task_id)  REFERENCES {$this->t('tasks')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_activity_actor FOREIGN KEY (actor_id) REFERENCES {$this->t('users')}(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('task_activity')}");
    }
};
