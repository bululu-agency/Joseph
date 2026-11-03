<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('settings')} (
            `key`      VARCHAR(100) NOT NULL,
            `value`    TEXT         NULL,
            is_secret  TINYINT(1)   NOT NULL DEFAULT 0,
            updated_at DATETIME     NULL,
            PRIMARY KEY (`key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('settings')}");
    }
};
