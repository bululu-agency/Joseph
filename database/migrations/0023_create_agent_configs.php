<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_configs')} (
  id                          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  scope_key                   VARCHAR(30) NOT NULL,
  project_id                  INT UNSIGNED NULL,
  is_enabled                  TINYINT(1) NULL,
  connection_id               INT UNSIGNED NULL,
  model                       VARCHAR(150) NULL,
  effort                      ENUM('default','low','medium','high','xhigh','max') NULL,
  max_output_tokens           INT UNSIGNED NULL,
  max_steps                   SMALLINT UNSIGNED NULL,
  approval_policy             ENUM('never','destructive','all_writes') NULL,
  system_prompt               TEXT NULL,
  tool_denylist               {$this->jsonType()} NULL,
  daily_user_token_limit      INT UNSIGNED NULL,
  monthly_project_token_limit BIGINT UNSIGNED NULL,
  updated_by                  INT UNSIGNED NULL,
  created_at                  DATETIME NOT NULL,
  updated_at                  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agcfg_scope (scope_key),
  CONSTRAINT fk_agcfg_project FOREIGN KEY (project_id)    REFERENCES {$this->t('projects')}(id)          ON DELETE CASCADE,
  CONSTRAINT fk_agcfg_conn    FOREIGN KEY (connection_id) REFERENCES {$this->t('agent_connections')}(id) ON DELETE SET NULL,
  CONSTRAINT fk_agcfg_user    FOREIGN KEY (updated_by)    REFERENCES {$this->t('users')}(id)             ON DELETE SET NULL

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->insert('agent_configs', [
            'scope_key' => 'global',
            'is_enabled' => 0,
            'effort' => 'medium',
            'max_output_tokens' => 16000,
            'max_steps' => 25,
            'approval_policy' => 'destructive',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_configs')}");
    }
};
