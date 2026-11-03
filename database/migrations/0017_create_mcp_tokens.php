<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('mcp_tokens')} (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id       INT UNSIGNED NOT NULL,
            created_by    INT UNSIGNED NULL,
            name          VARCHAR(100) NOT NULL,
            kind          ENUM('pat','oauth') NOT NULL DEFAULT 'pat',
            token_hash    CHAR(64)     NOT NULL,
            token_prefix  CHAR(12)     NOT NULL,
            scopes        VARCHAR(100) NOT NULL DEFAULT 'read,write',
            project_ids   TEXT         NULL,
            oauth_client_id VARCHAR(100) NULL,
            refresh_hash  CHAR(64)     NULL,
            last_client   VARCHAR(150) NULL,
            last_used_at  DATETIME     NULL,
            last_ip       VARCHAR(45)  NULL,
            request_count INT UNSIGNED NOT NULL DEFAULT 0,
            expires_at    DATETIME     NULL,
            revoked_at    DATETIME     NULL,
            created_at    DATETIME     NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_mcp_token_hash (token_hash),
            KEY idx_mcp_tokens_user (user_id),
            CONSTRAINT fk_mcp_tokens_user    FOREIGN KEY (user_id)    REFERENCES {$this->t('users')}(id) ON DELETE CASCADE,
            CONSTRAINT fk_mcp_tokens_creator FOREIGN KEY (created_by) REFERENCES {$this->t('users')}(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('mcp_tokens')}");
    }
};
