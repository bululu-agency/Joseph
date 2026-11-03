<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!$this->hasColumn('task_activity', 'source')) {
            $this->exec("ALTER TABLE {$this->t('task_activity')}
                ADD COLUMN source ENUM('web','mcp') NOT NULL DEFAULT 'web' AFTER payload,
                ADD COLUMN mcp_token_id INT UNSIGNED NULL AFTER source,
                ADD CONSTRAINT fk_activity_mcp_token FOREIGN KEY (mcp_token_id) REFERENCES {$this->t('mcp_tokens')}(id) ON DELETE SET NULL");
        }
    }

    public function down(): void
    {
        if ($this->hasColumn('task_activity', 'source')) {
            $this->exec("ALTER TABLE {$this->t('task_activity')} DROP FOREIGN KEY fk_activity_mcp_token");
            $this->exec("ALTER TABLE {$this->t('task_activity')} DROP COLUMN mcp_token_id, DROP COLUMN source");
        }
    }
};
