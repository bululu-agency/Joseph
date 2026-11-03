<?php

declare(strict_types=1);

namespace Joseph\Models;

use Joseph\Core\Database;

/**
 * Thin base for data mappers: static methods that take/return arrays.
 * No ORM magic, no relations — joins are written explicitly in Services.
 */
abstract class Model
{
    protected static string $table;
    private static ?Database $db = null;

    public static function boot(Database $db): void
    {
        self::$db = $db;
    }

    protected static function db(): Database
    {
        if (self::$db === null) {
            throw new \RuntimeException('Model::boot() was never called');
        }
        return self::$db;
    }

    public static function find(int $id): ?array
    {
        return static::db()->fetchOne(
            'SELECT * FROM ' . static::db()->table(static::$table) . ' WHERE id = :id',
            ['id' => $id]
        );
    }

    public static function where(string $where, array $params = [], string $order = 'id ASC'): array
    {
        return static::db()->fetchAll(
            'SELECT * FROM ' . static::db()->table(static::$table) . ' WHERE ' . $where . ' ORDER BY ' . $order,
            $params
        );
    }

    public static function create(array $data): int
    {
        $data['created_at'] ??= date('Y-m-d H:i:s');
        return static::db()->insert(static::$table, $data);
    }

    public static function update(int $id, array $data): int
    {
        $data['updated_at'] ??= date('Y-m-d H:i:s');
        return static::db()->update(static::$table, $data, 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): int
    {
        return static::db()->delete(static::$table, 'id = :id', ['id' => $id]);
    }
}
