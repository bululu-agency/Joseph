<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_usage')} (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usage_date         DATE NOT NULL,
  user_id            INT UNSIGNED NOT NULL,
  project_id         INT UNSIGNED NOT NULL,
  connection_id      INT UNSIGNED NOT NULL DEFAULT 0,
  model              VARCHAR(150) NOT NULL,
  requests           INT UNSIGNED NOT NULL DEFAULT 0,
  errors             INT UNSIGNED NOT NULL DEFAULT 0,
  input_tokens       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens      BIGINT UNSIGNED NOT NULL DEFAULT 0,
  cache_read_tokens  BIGINT UNSIGNED NOT NULL DEFAULT 0,
  cache_write_tokens BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agusage (usage_date, user_id, project_id, connection_id, model),
  KEY idx_agusage_project (project_id, usage_date),
  KEY idx_agusage_user (user_id, usage_date)

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_usage')}");
    }
};
