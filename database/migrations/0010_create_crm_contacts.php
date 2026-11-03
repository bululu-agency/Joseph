<?php

declare(strict_types=1);

use Joseph\Database\Migration;

/**
 * Creates crm_contacts, then adds the deferred FK from tasks.crm_contact_id
 * (tasks was created in 0006, before this table existed).
 */
return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('crm_contacts')} (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            project_id  INT UNSIGNED NOT NULL,
            company     VARCHAR(150) NULL,
            name        VARCHAR(150) NOT NULL,
            email       VARCHAR(190) NULL,
            phone       VARCHAR(50)  NULL,
            notes       TEXT         NULL,
            created_by  INT UNSIGNED NULL,
            created_at  DATETIME     NOT NULL,
            updated_at  DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_contacts_project (project_id),
            KEY idx_contacts_email (email),
            CONSTRAINT fk_contacts_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_contacts_creator FOREIGN KEY (created_by) REFERENCES {$this->t('users')}(id)    ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->exec("ALTER TABLE {$this->t('tasks')}
            ADD CONSTRAINT fk_tasks_contact FOREIGN KEY (crm_contact_id) REFERENCES {$this->t('crm_contacts')}(id) ON DELETE SET NULL");
    }

    public function down(): void
    {
        $this->exec("ALTER TABLE {$this->t('tasks')} DROP FOREIGN KEY fk_tasks_contact");
        $this->exec("DROP TABLE IF EXISTS {$this->t('crm_contacts')}");
    }
};
