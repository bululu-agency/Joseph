<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('mcp_requests')} (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            token_id     INT UNSIGNED NULL,
            user_id      INT UNSIGNED NULL,
            method       VARCHAR(40)  NOT NULL,
            tool_name    VARCHAR(60)  NULL,
            project_id   INT UNSIGNED NULL,
            task_id      INT UNSIGNED NULL,
            outcome      ENUM('ok','tool_error','auth_error','rate_limited','protocol_error','server_error') NOT NULL,
            error_message VARCHAR(255) NULL,
            duration_ms  INT UNSIGNED NOT NULL DEFAULT 0,
            ip           VARCHAR(45)  NULL,
            client       VARCHAR(150) NULL,
            request_body  TEXT NULL,
            response_body TEXT NULL,
            created_at   DATETIME     NOT NULL,
            PRIMARY KEY (id),
            KEY idx_mcpreq_user_time (user_id, created_at),
            KEY idx_mcpreq_token_time (token_id, created_at),
            KEY idx_mcpreq_tool (tool_name, created_at),
            KEY idx_mcpreq_time (created_at),
            CONSTRAINT fk_mcpreq_token FOREIGN KEY (token_id) REFERENCES {$this->t('mcp_tokens')}(id) ON DELETE SET NULL,
            CONSTRAINT fk_mcpreq_user  FOREIGN KEY (user_id)  REFERENCES {$this->t('users')}(id)      ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('mcp_requests')}");
    }
};
