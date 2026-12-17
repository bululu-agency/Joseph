<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("ALTER TABLE {$this->t('task_activity')}
            MODIFY COLUMN source ENUM('web','mcp','agent') NOT NULL DEFAULT 'web',
            ADD COLUMN agent_run_id INT UNSIGNED NULL AFTER mcp_token_id,
            ADD CONSTRAINT fk_activity_agent_run FOREIGN KEY (agent_run_id) REFERENCES {$this->t('agent_runs')}(id) ON DELETE SET NULL");
    }

    public function down(): void
    {
        $this->exec("ALTER TABLE {$this->t('task_activity')} DROP FOREIGN KEY fk_activity_agent_run");
        $this->exec("ALTER TABLE {$this->t('task_activity')} DROP COLUMN agent_run_id");
        $this->exec("UPDATE {$this->t('task_activity')} SET source = 'web' WHERE source = 'agent'");
        $this->exec("ALTER TABLE {$this->t('task_activity')} MODIFY COLUMN source ENUM('web','mcp') NOT NULL DEFAULT 'web'");
    }
};
