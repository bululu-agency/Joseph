<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('remember_tokens')} (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id    INT UNSIGNED NOT NULL,
            selector   CHAR(24)     NOT NULL,
            validator_hash CHAR(64) NOT NULL,
            expires_at DATETIME     NOT NULL,
            created_at DATETIME     NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_selector (selector),
            KEY idx_rt_user (user_id),
            CONSTRAINT fk_rt_user FOREIGN KEY (user_id) REFERENCES {$this->t('users')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('remember_tokens')}");
    }
};
