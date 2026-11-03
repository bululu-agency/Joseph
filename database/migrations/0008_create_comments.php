<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('comments')} (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id    INT UNSIGNED NOT NULL,
            user_id    INT UNSIGNED NULL,
            body       TEXT         NOT NULL,
            created_at DATETIME     NOT NULL,
            updated_at DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_comments_task (task_id, created_at),
            CONSTRAINT fk_comments_task FOREIGN KEY (task_id) REFERENCES {$this->t('tasks')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES {$this->t('users')}(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('comments')}");
    }
};
