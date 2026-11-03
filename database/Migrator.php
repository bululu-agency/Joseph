<?php

declare(strict_types=1);

namespace Joseph\Database;

use Joseph\Core\Database;

/**
 * Tracks and executes migration files. See blueprint §5.
 */
final class Migrator
{
    public function __construct(private Database $db, private string $migrationsDir)
    {
    }

    public function ensureTable(): void
    {
        $this->db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS ' . $this->db->table('migrations') . ' ('
            . 'id INT UNSIGNED NOT NULL AUTO_INCREMENT, '
            . 'version VARCHAR(64) NOT NULL, '
            . 'batch INT UNSIGNED NOT NULL, '
            . 'executed_at DATETIME NOT NULL, '
            . 'PRIMARY KEY (id), UNIQUE KEY uq_version (version)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /** @return string[] version stems, naturally sorted */
    public function available(): array
    {
        $files = glob($this->migrationsDir . '/*.php') ?: [];
        $versions = array_map(static fn (string $f) => basename($f, '.php'), $files);
        sort($versions, SORT_NATURAL);
        return $versions;
    }

    public function applied(): array
    {
        $this->ensureTable();
        $rows = $this->db->fetchAll('SELECT version FROM ' . $this->db->table('migrations') . ' ORDER BY version ASC');
        return array_column($rows, 'version');
    }

    public function pending(): array
    {
        return array_values(array_diff($this->available(), $this->applied()));
    }

    public function up(?callable $log = null): int
    {
        $this->ensureTable();
        $pending = $this->pending();
        if ($pending === []) {
            return 0;
        }

        $batch = (int) $this->db->fetchColumn('SELECT COALESCE(MAX(batch), 0) + 1 FROM ' . $this->db->table('migrations'));
        $count = 0;

        foreach ($pending as $version) {
            /** @var Migration $migration */
            $migration = require $this->migrationsDir . '/' . $version . '.php';
            $migration->setDatabase($this->db);

            try {
                $migration->up();
                $this->db->insert('migrations', [
                    'version' => $version,
                    'batch' => $batch,
                    'executed_at' => date('Y-m-d H:i:s'),
                ]);
                $count++;
                if ($log) {
                    $log("Migrated: $version");
                }
            } catch (\Throwable $e) {
                throw new \RuntimeException("Migration $version failed: " . $e->getMessage(), 0, $e);
            }
        }

        return $count;
    }

    public function down(int $steps = 1): int
    {
        $this->ensureTable();
        $count = 0;

        for ($i = 0; $i < $steps; $i++) {
            $lastBatch = $this->db->fetchColumn('SELECT MAX(batch) FROM ' . $this->db->table('migrations'));
            if ($lastBatch === false || $lastBatch === null) {
                break;
            }

            $versions = $this->db->fetchAll(
                'SELECT version FROM ' . $this->db->table('migrations') . ' WHERE batch = :b ORDER BY version DESC',
                ['b' => $lastBatch]
            );

            foreach ($versions as $row) {
                $version = $row['version'];
                $path = $this->migrationsDir . '/' . $version . '.php';
                if (!is_file($path)) {
                    continue;
                }
                /** @var Migration $migration */
                $migration = require $path;
                $migration->setDatabase($this->db);
                $migration->down();
                $this->db->delete('migrations', 'version = :v', ['v' => $version]);
                $count++;
            }
        }

        return $count;
    }

    public function status(): array
    {
        $applied = $this->applied();
        $result = [];
        foreach ($this->available() as $version) {
            $result[] = [
                'version' => $version,
                'applied' => in_array($version, $applied, true),
            ];
        }
        return $result;
    }

    public function fresh(?callable $log = null): int
    {
        $applied = $this->applied();
        $batches = (int) $this->db->fetchColumn('SELECT COALESCE(MAX(batch), 0) FROM ' . $this->db->table('migrations'));
        if ($applied !== []) {
            $this->down($batches);
        }
        return $this->up($log);
    }
}
