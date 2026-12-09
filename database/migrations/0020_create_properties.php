<?php

declare(strict_types=1);

use Joseph\Database\Migration;

/**
 * Notion-style custom properties, scoped per project (like labels and
 * columns already are). `columns`/`tasks.column_id` are left untouched —
 * the built-in "Status" grouping keeps working exactly as before; this
 * only adds a parallel store for genuinely new, user-defined properties.
 *
 * task_property_values holds one row per (task, property) for
 * single-valued types; multi_select uses a separate join table, the same
 * shape as the existing labels/task_labels pair.
 */
return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('properties')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id  INT UNSIGNED NOT NULL,
            name        VARCHAR(100) NOT NULL,
            type        ENUM('text','number','boolean','date','select','multi_select','status','assignee') NOT NULL,
            position    INT UNSIGNED NOT NULL DEFAULT 0,
            created_at  DATETIME     NOT NULL,
            updated_at  DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_properties_project_pos (project_id, position),
            CONSTRAINT fk_properties_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->exec("CREATE TABLE {$this->t('property_options')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            property_id INT UNSIGNED NOT NULL,
            label       VARCHAR(100) NOT NULL,
            color       CHAR(7)      NOT NULL DEFAULT '#6B7280',
            category    ENUM('todo','in_progress','done') NULL,
            position    INT UNSIGNED NOT NULL DEFAULT 0,
            created_at  DATETIME     NOT NULL,
            PRIMARY KEY (id),
            KEY idx_options_property_pos (property_id, position),
            CONSTRAINT fk_options_property FOREIGN KEY (property_id) REFERENCES {$this->t('properties')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->exec("CREATE TABLE {$this->t('task_property_values')} (
            task_id        INT UNSIGNED NOT NULL,
            property_id    INT UNSIGNED NOT NULL,
            value_text     MEDIUMTEXT    NULL,
            value_number   DECIMAL(20,4) NULL,
            value_boolean  TINYINT(1)    NULL,
            value_date     DATE          NULL,
            value_option_id INT UNSIGNED NULL,
            value_user_id  INT UNSIGNED  NULL,
            updated_at     DATETIME      NULL,
            PRIMARY KEY (task_id, property_id),
            KEY idx_tpv_property (property_id),
            KEY idx_tpv_option (value_option_id),
            KEY idx_tpv_user (value_user_id),
            CONSTRAINT fk_tpv_task     FOREIGN KEY (task_id)        REFERENCES {$this->t('tasks')}(id)            ON DELETE CASCADE,
            CONSTRAINT fk_tpv_property FOREIGN KEY (property_id)    REFERENCES {$this->t('properties')}(id)       ON DELETE CASCADE,
            CONSTRAINT fk_tpv_option   FOREIGN KEY (value_option_id) REFERENCES {$this->t('property_options')}(id) ON DELETE SET NULL,
            CONSTRAINT fk_tpv_user     FOREIGN KEY (value_user_id)  REFERENCES {$this->t('users')}(id)            ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->exec("CREATE TABLE {$this->t('task_property_option_values')} (
            task_id     INT UNSIGNED NOT NULL,
            property_id INT UNSIGNED NOT NULL,
            option_id   INT UNSIGNED NOT NULL,
            PRIMARY KEY (task_id, property_id, option_id),
            KEY idx_tpov_option (option_id),
            CONSTRAINT fk_tpov_task     FOREIGN KEY (task_id)     REFERENCES {$this->t('tasks')}(id)            ON DELETE CASCADE,
            CONSTRAINT fk_tpov_property FOREIGN KEY (property_id) REFERENCES {$this->t('properties')}(id)       ON DELETE CASCADE,
            CONSTRAINT fk_tpov_option   FOREIGN KEY (option_id)   REFERENCES {$this->t('property_options')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('task_property_option_values')}");
        $this->exec("DROP TABLE IF EXISTS {$this->t('task_property_values')}");
        $this->exec("DROP TABLE IF EXISTS {$this->t('property_options')}");
        $this->exec("DROP TABLE IF EXISTS {$this->t('properties')}");
    }
};
