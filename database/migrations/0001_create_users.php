<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('users')} (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name           VARCHAR(100)  NOT NULL,
            email          VARCHAR(190)  NOT NULL,
            password_hash  VARCHAR(255)  NOT NULL,
            role           ENUM('admin','collaborator','viewer') NOT NULL DEFAULT 'viewer',
            timezone       VARCHAR(64)   NOT NULL DEFAULT 'UTC',
            is_active      TINYINT(1)    NOT NULL DEFAULT 1,
            notify_email   TINYINT(1)    NOT NULL DEFAULT 1,
            last_login_at  DATETIME      NULL,
            created_at     DATETIME      NOT NULL,
            updated_at     DATETIME      NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_users_email (email),
            KEY idx_users_role (role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('users')}");
    }
};
