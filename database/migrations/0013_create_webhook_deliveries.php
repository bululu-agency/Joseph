<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('webhook_deliveries')} (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
            webhook_id     INT UNSIGNED NOT NULL,
            event          VARCHAR(60)  NOT NULL,
            payload        MEDIUMTEXT   NOT NULL,
            status         ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
            attempts       TINYINT UNSIGNED NOT NULL DEFAULT 0,
            response_code  SMALLINT     NULL,
            response_body  TEXT         NULL,
            error          VARCHAR(500) NULL,
            next_retry_at  DATETIME     NULL,
            created_at     DATETIME     NOT NULL,
            delivered_at   DATETIME     NULL,
            PRIMARY KEY (id),
            KEY idx_wd_webhook (webhook_id, created_at),
            KEY idx_wd_retry (status, next_retry_at),
            CONSTRAINT fk_wd_webhook FOREIGN KEY (webhook_id) REFERENCES {$this->t('webhooks')}(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('webhook_deliveries')}");
    }
};
