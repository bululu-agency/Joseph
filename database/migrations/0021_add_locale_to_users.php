<?php

declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        // NULL = "no preference": fall back to the browser language, then English.
        $this->exec("ALTER TABLE {$this->t('users')} ADD COLUMN locale VARCHAR(5) NULL AFTER timezone");
    }

    public function down(): void
    {
        $this->exec("ALTER TABLE {$this->t('users')} DROP COLUMN locale");
    }
};
