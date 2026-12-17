<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('agent_mcp_servers')} (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  scope_key             VARCHAR(30) NOT NULL,
  project_id            INT UNSIGNED NULL,
  slug                  VARCHAR(30) NOT NULL,
  name                  VARCHAR(100) NOT NULL,
  url                   VARCHAR(255) NOT NULL,
  auth_header_name      VARCHAR(60) NULL,
  auth_secret_enc       TEXT NULL,
  enabled_tools         {$this->jsonType()} NULL,
  require_approval      ENUM('never','writes','always') NOT NULL DEFAULT 'writes',
  allow_private_network TINYINT(1) NOT NULL DEFAULT 0,
  timeout_sec           SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  tools_cache           {$this->jsonType()} NULL,
  tools_cached_at       DATETIME NULL,
  last_error            VARCHAR(500) NULL,
  is_enabled            TINYINT(1) NOT NULL DEFAULT 1,
  created_by            INT UNSIGNED NULL,
  created_at            DATETIME NOT NULL,
  updated_at            DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agmcp_scope_slug (scope_key, slug),
  CONSTRAINT fk_agmcp_project FOREIGN KEY (project_id) REFERENCES {$this->t('projects')}(id) ON DELETE CASCADE,
  CONSTRAINT fk_agmcp_creator FOREIGN KEY (created_by) REFERENCES {$this->t('users')}(id)    ON DELETE SET NULL

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('agent_mcp_servers')}");
    }
};
