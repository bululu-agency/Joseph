<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_tool_calls')} (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  run_id           INT UNSIGNED NOT NULL,
  message_id       BIGINT UNSIGNED NOT NULL,
  provider_call_id VARCHAR(100) NOT NULL,
  tool_name        VARCHAR(100) NOT NULL,
  source           ENUM('internal','mcp','skill') NOT NULL DEFAULT 'internal',
  arguments        MEDIUMTEXT NOT NULL,
  status           ENUM('pending','awaiting_approval','denied','running','succeeded','failed','interrupted') NOT NULL DEFAULT 'pending',
  mutates          TINYINT(1) NOT NULL DEFAULT 0,
  result           MEDIUMTEXT NULL,
  is_error         TINYINT(1) NOT NULL DEFAULT 0,
  decided_by       INT UNSIGNED NULL,
  decided_at       DATETIME NULL,
  started_at       DATETIME NULL,
  finished_at      DATETIME NULL,
  duration_ms      INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agtc_call (run_id, provider_call_id),
  KEY idx_agtc_status (run_id, status),
  CONSTRAINT fk_agtc_run FOREIGN KEY (run_id)     REFERENCES {$this->t('agent_runs')}(id)     ON DELETE CASCADE,
  CONSTRAINT fk_agtc_msg FOREIGN KEY (message_id) REFERENCES {$this->t('agent_messages')}(id) ON DELETE CASCADE

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_tool_calls')}");
    }
};
