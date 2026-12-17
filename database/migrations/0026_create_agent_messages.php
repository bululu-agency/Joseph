<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_messages')} (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  session_id     INT UNSIGNED NOT NULL,
  run_id         INT UNSIGNED NULL,
  seq            INT UNSIGNED NOT NULL,
  role           ENUM('user','assistant','tool','system_note') NOT NULL,
  content        MEDIUMTEXT NOT NULL,
  provider_raw   MEDIUMTEXT NULL,
  model          VARCHAR(150) NULL,
  meta           {$this->jsonType()} NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agmsg_seq (session_id, seq),
  KEY idx_agmsg_run (run_id),
  CONSTRAINT fk_agmsg_session FOREIGN KEY (session_id) REFERENCES {$this->t('agent_sessions')}(id) ON DELETE CASCADE,
  CONSTRAINT fk_agmsg_run     FOREIGN KEY (run_id)     REFERENCES {$this->t('agent_runs')}(id)     ON DELETE SET NULL

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_messages')}");
    }
};
