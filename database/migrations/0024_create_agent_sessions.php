<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_sessions')} (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  project_id     INT UNSIGNED NOT NULL,
  title          VARCHAR(150) NULL,
  last_seq       INT UNSIGNED NOT NULL DEFAULT 0,
  is_archived    TINYINT(1) NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_agsess_user_project (user_id, project_id, updated_at),
  CONSTRAINT fk_agsess_user    FOREIGN KEY (user_id)    REFERENCES {$this->t('users')}(id)    ON DELETE CASCADE,
  CONSTRAINT fk_agsess_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_sessions')}");
    }
};
