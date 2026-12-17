<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_skills')} (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  scope_key    VARCHAR(30) NOT NULL,
  project_id   INT UNSIGNED NULL,
  slug         VARCHAR(60) NOT NULL,
  name         VARCHAR(100) NOT NULL,
  description  VARCHAR(500) NOT NULL,
  instructions MEDIUMTEXT NOT NULL,
  activation   ENUM('always','on_demand') NOT NULL DEFAULT 'on_demand',
  http_tools   {$this->jsonType()} NULL,
  http_secret_enc TEXT NULL,
  is_enabled   TINYINT(1) NOT NULL DEFAULT 1,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agskill_scope_slug (scope_key, slug),
  CONSTRAINT fk_agskill_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE,
  CONSTRAINT fk_agskill_creator FOREIGN KEY (created_by) REFERENCES {$this->t('users')}(id)    ON DELETE SET NULL

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_skills')}");
    }
};
