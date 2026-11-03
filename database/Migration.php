<?php

declare(strict_types=1);

namespace Joseph\Database;

use Joseph\Core\Database;

/**
 * Base class for every migration file. Each migration file returns an
 * anonymous class extending this one.
 */
abstract class Migration
{
    protected Database $db;

    public function setDatabase(Database $db): void
    {
        $this->db = $db;
    }

    abstract public function up(): void;

    abstract public function down(): void;

    protected function t(string $name): string
    {
        return $this->db->table($name);
    }

    protected function exec(string $sql): void
    {
        $this->db->pdo()->exec($sql);
    }

    protected function hasTable(string $name): bool
    {
        // information_schema (not SHOW) because MySQL cannot run SHOW
        // statements as real server-side prepared statements with bound
        // parameters (emulated prepares are disabled in Database).
        $full = $this->db->prefix() . $name;
        $stmt = $this->db->pdo()->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name'
        );
        $stmt->execute(['name' => $full]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    protected function hasColumn(string $table, string $column): bool
    {
        $full = $this->db->prefix() . $table;
        $stmt = $this->db->pdo()->prepare(
            'SELECT COUNT(*) FROM information_schema.columns '
            . 'WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :col'
        );
        $stmt->execute(['table' => $full, 'col' => $column]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    /**
     * MySQL < 5.7.8 has no native JSON type; fall back to TEXT.
     */
    protected function jsonType(): string
    {
        $version = $this->db->serverVersion();
        if (str_contains($version, 'MariaDB')) {
            return 'LONGTEXT';
        }
        return version_compare(preg_replace('/[^0-9.].*$/', '', $version), '5.7.8', '>=') ? 'JSON' : 'TEXT';
    }
}
