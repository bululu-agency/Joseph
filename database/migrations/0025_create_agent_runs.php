<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_runs')} (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  session_id       INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  project_id       INT UNSIGNED NOT NULL,
  status           ENUM('queued','running','waiting_approval','retry_wait','completed','failed','cancelled') NOT NULL DEFAULT 'queued',
  phase            ENUM('waiting','thinking','tool','summarizing') NOT NULL DEFAULT 'waiting',
  phase_detail     VARCHAR(190) NULL,
  notice           ENUM('truncated','refused','step_limit') NULL,
  config_snapshot  {$this->jsonType()} NOT NULL,
  step_count       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  retry_count      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at  DATETIME NULL,
  locked_by        CHAR(16) NULL,
  locked_until     DATETIME NULL,
  heartbeat_at     DATETIME NULL,
  cancel_requested TINYINT(1) NOT NULL DEFAULT 0,
  error_code       VARCHAR(40) NULL,
  error_message    VARCHAR(500) NULL,
  error_detail     TEXT NULL,
  error_meta       {$this->jsonType()} NULL,
  input_tokens     INT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens    INT UNSIGNED NOT NULL DEFAULT 0,
  started_at       DATETIME NULL,
  finished_at      DATETIME NULL,
  notified_at      DATETIME NULL,
  created_at       DATETIME NOT NULL,
  updated_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_agrun_queue (status, next_attempt_at),
  KEY idx_agrun_lease (locked_until),
  KEY idx_agrun_session (session_id, created_at),
  KEY idx_agrun_user_status (user_id, status),
  CONSTRAINT fk_agrun_session FOREIGN KEY (session_id) REFERENCES {$this->t('agent_sessions')}(id) ON DELETE CASCADE,
  CONSTRAINT fk_agrun_user    FOREIGN KEY (user_id)    REFERENCES {$this->t('users')}(id)          ON DELETE CASCADE,
  CONSTRAINT fk_agrun_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id)       ON DELETE CASCADE

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_runs')}");
    }
};
