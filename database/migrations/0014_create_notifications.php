<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('notifications')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id     INT UNSIGNED NOT NULL,
            type        VARCHAR(40)  NOT NULL,
            task_id     INT UNSIGNED NULL,
            project_id  INT UNSIGNED NULL,
            message     VARCHAR(255) NOT NULL,
            is_read     TINYINT(1)   NOT NULL DEFAULT 0,
            email_status ENUM('skipped','pending','sent','failed') NOT NULL DEFAULT 'skipped',
            email_error  VARCHAR(255) NULL,
            created_at  DATETIME     NOT NULL,
            PRIMARY KEY (id),
            KEY idx_notif_user_read (user_id, is_read, created_at),
            KEY idx_notif_email (email_status),
            CONSTRAINT fk_notif_user    FOREIGN KEY (user_id)    REFERENCES {$this->t('users')}(id)    ON DELETE CASCADE,
            CONSTRAINT fk_notif_task    FOREIGN KEY (task_id)    REFERENCES {$this->t('tasks')}(id)    ON DELETE CASCADE,
            CONSTRAINT fk_notif_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('notifications')}");
    }
};
