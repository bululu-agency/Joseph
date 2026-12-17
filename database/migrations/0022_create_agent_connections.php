<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_connections')} (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name                  VARCHAR(100) NOT NULL,
  provider              ENUM('anthropic','openai_compatible','openrouter') NOT NULL,
  base_url              VARCHAR(255) NOT NULL,
  api_key_enc           TEXT NULL,
  api_key_hint          VARCHAR(12) NULL,
  extra_headers_enc     TEXT NULL,
  supports_reasoning_effort TINYINT(1) NOT NULL DEFAULT 0,
  allow_private_network TINYINT(1) NOT NULL DEFAULT 0,
  timeout_sec           SMALLINT UNSIGNED NOT NULL DEFAULT 120,
  is_active             TINYINT(1) NOT NULL DEFAULT 1,
  last_test_at          DATETIME NULL,
  last_test_ok          TINYINT(1) NULL,
  last_test_error       VARCHAR(500) NULL,
  created_by            INT UNSIGNED NULL,
  created_at            DATETIME NOT NULL,
  updated_at            DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_agconn_creator FOREIGN KEY (created_by) REFERENCES {$this->t('users')}(id) ON DELETE SET NULL

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_connections')}");
    }
};
