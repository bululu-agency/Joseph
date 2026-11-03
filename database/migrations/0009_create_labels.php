<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('labels')} (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id INT UNSIGNED NOT NULL,
            name       VARCHAR(60)  NOT NULL,
            color      CHAR(7)      NOT NULL DEFAULT '#6B7280',
            created_at DATETIME     NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_labels_project_name (project_id, name),
            CONSTRAINT fk_labels_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->exec("CREATE TABLE {$this->t('task_labels')} (
            task_id  INT UNSIGNED NOT NULL,
            label_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (task_id, label_id),
            KEY idx_tl_label (label_id),
            CONSTRAINT fk_tl_task  FOREIGN KEY (task_id)  REFERENCES {$this->t('tasks')}(id)  ON DELETE CASCADE,
            CONSTRAINT fk_tl_label FOREIGN KEY (label_id) REFERENCES {$this->t('labels')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('task_labels')}");
        $this->exec("DROP TABLE IF EXISTS {$this->t('labels')}");
    }
};
