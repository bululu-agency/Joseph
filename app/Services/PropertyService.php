<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Notion-style custom properties, scoped per project. Handles the property
 * catalog (define/rename/reorder/delete properties and their options) and
 * the per-task values store. Deliberately separate from TaskService /
 * ColumnService: the built-in "Status" grouping (columns + tasks.column_id)
 * is untouched by this — it's a parallel store for new, user-defined fields.
 */
final class PropertyService
{
    private const TYPES = ['text', 'number', 'boolean', 'date', 'select', 'multi_select', 'status', 'assignee'];
    private const OPTION_TYPES = ['select', 'multi_select', 'status'];
    private const CATEGORIES = ['todo', 'in_progress', 'done'];

    public function __construct(private Database $db)
    {
    }

    public static function isValidType(string $type): bool
    {
        return in_array($type, self::TYPES, true);
    }

    /** Full catalog for a project: properties ordered by position, each with its options. */
    public function listForProject(int $projectId): array
    {
        $properties = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('properties') . ' WHERE project_id = :pid ORDER BY position ASC',
            ['pid' => $projectId]
        );
        if ($properties === []) {
            return [];
        }

        $ids = array_map(static fn (array $p) => (int) $p['id'], $properties);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $options = $this->db->query(
            'SELECT * FROM ' . $this->db->table('property_options') . " WHERE property_id IN ($placeholders) ORDER BY position ASC",
            $ids
        )->fetchAll();

        $byProperty = [];
        foreach ($options as $o) {
            $byProperty[(int) $o['property_id']][] = $this->formatOption($o);
        }

        return array_map(
            fn (array $p) => $this->formatProperty($p, $byProperty[(int) $p['id']] ?? []),
            $properties
        );
    }

    /** Raw property row (plus project_id), for authorization checks. Throws 404. */
    public function find(int $id): array
    {
        $property = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('properties') . ' WHERE id = :id', ['id' => $id]);
        if ($property === null) {
            throw new HttpException(404, t('properties.not_found'));
        }
        return $property;
    }

    /** Option row plus its parent property's project_id, for authorization checks. Throws 404. */
    public function findOption(int $id): array
    {
        $row = $this->db->fetchOne(
            'SELECT po.*, p.project_id AS property_project_id, p.type AS property_type FROM '
            . $this->db->table('property_options') . ' po JOIN ' . $this->db->table('properties')
            . ' p ON p.id = po.property_id WHERE po.id = :id',
            ['id' => $id]
        );
        if ($row === null) {
            throw new HttpException(404, t('properties.option_not_found'));
        }
        return $row;
    }

    public function create(int $projectId, array $data): array
    {
        $type = (string) ($data['type'] ?? '');
        if (!self::isValidType($type)) {
            throw new HttpException(422, t('properties.invalid_type'));
        }

        $position = (int) $this->db->fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM ' . $this->db->table('properties') . ' WHERE project_id = :pid',
            ['pid' => $projectId]
        );

        $id = $this->db->insert('properties', [
            'project_id' => $projectId,
            'name' => $data['name'],
            'type' => $type,
            'position' => $position,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->formatProperty($this->find($id), []);
    }

    public function update(int $id, array $data): array
    {
        $allowed = array_intersect_key($data, array_flip(['name']));
        if ($allowed !== []) {
            $allowed['updated_at'] = date('Y-m-d H:i:s');
            $this->db->update('properties', $allowed, 'id = :id', ['id' => $id]);
        }

        $property = $this->find($id);
        return $this->formatProperty($property, $this->optionsFor($id));
    }

    public function reorder(int $projectId, array $orderedIds): void
    {
        $this->db->transaction(function () use ($projectId, $orderedIds) {
            foreach ($orderedIds as $position => $id) {
                $this->db->update(
                    'properties',
                    ['position' => $position],
                    'id = :id AND project_id = :pid',
                    ['id' => (int) $id, 'pid' => $projectId]
                );
            }
        });
    }

    public function delete(int $id): void
    {
        // Cascades property_options, task_property_values and
        // task_property_option_values via FK ON DELETE CASCADE.
        $this->db->delete('properties', 'id = :id', ['id' => $id]);
    }

    public function createOption(int $propertyId, array $data): array
    {
        $property = $this->find($propertyId);
        if (!in_array($property['type'], self::OPTION_TYPES, true)) {
            throw new HttpException(422, t('properties.no_options', ['type' => $property['type']]));
        }

        $position = (int) $this->db->fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM ' . $this->db->table('property_options') . ' WHERE property_id = :pid',
            ['pid' => $propertyId]
        );

        $category = $property['type'] === 'status' ? ($data['category'] ?? 'todo') : null;
        if ($category !== null && !in_array($category, self::CATEGORIES, true)) {
            throw new HttpException(422, t('properties.invalid_category'));
        }

        $id = $this->db->insert('property_options', [
            'property_id' => $propertyId,
            'label' => $data['label'],
            'color' => $data['color'] ?? '#6B7280',
            'category' => $category,
            'position' => $position,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->formatOption($this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('property_options') . ' WHERE id = :id',
            ['id' => $id]
        ));
    }

    public function updateOption(int $id, array $data): array
    {
        $option = $this->findOption($id);

        $allowed = array_intersect_key($data, array_flip(['label', 'color', 'category']));
        if (array_key_exists('category', $allowed)) {
            if ($option['property_type'] !== 'status') {
                unset($allowed['category']);
            } elseif ($allowed['category'] !== null && !in_array($allowed['category'], self::CATEGORIES, true)) {
                throw new HttpException(422, t('properties.invalid_category'));
            }
        }

        if ($allowed !== []) {
            $this->db->update('property_options', $allowed, 'id = :id', ['id' => $id]);
        }

        return $this->formatOption($this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('property_options') . ' WHERE id = :id',
            ['id' => $id]
        ));
    }

    public function reorderOptions(int $propertyId, array $orderedIds): void
    {
        $this->db->transaction(function () use ($propertyId, $orderedIds) {
            foreach ($orderedIds as $position => $id) {
                $this->db->update(
                    'property_options',
                    ['position' => $position],
                    'id = :id AND property_id = :pid',
                    ['id' => (int) $id, 'pid' => $propertyId]
                );
            }
        });
    }

    public function deleteOption(int $id): void
    {
        // Cascades task_property_values.value_option_id (SET NULL) and
        // task_property_option_values rows (CASCADE).
        $this->db->delete('property_options', 'id = :id', ['id' => $id]);
    }

    /**
     * Property values for a set of tasks, keyed by task id then property
     * id. Every property gets a default entry (null, or [] for
     * multi_select) for every task, even when no row exists yet, so the
     * frontend never has to guess a shape from absence.
     */
    public function valuesForTasks(array $properties, array $taskIds): array
    {
        $taskIds = array_map('intval', $taskIds);
        $result = [];
        foreach ($taskIds as $tid) {
            $result[$tid] = [];
            foreach ($properties as $p) {
                $result[$tid][$p['id']] = $p['type'] === 'multi_select' ? [] : null;
            }
        }

        if ($taskIds === [] || $properties === []) {
            return $result;
        }

        $typeByProperty = [];
        foreach ($properties as $p) {
            $typeByProperty[$p['id']] = $p['type'];
        }

        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));

        $rows = $this->db->query(
            'SELECT * FROM ' . $this->db->table('task_property_values') . " WHERE task_id IN ($placeholders)",
            $taskIds
        )->fetchAll();

        foreach ($rows as $row) {
            $tid = (int) $row['task_id'];
            $pid = (int) $row['property_id'];
            if (!isset($typeByProperty[$pid]) || !isset($result[$tid])) {
                continue;
            }
            $result[$tid][$pid] = $this->normalizeSingleValue($typeByProperty[$pid], $row);
        }

        $multiRows = $this->db->query(
            'SELECT * FROM ' . $this->db->table('task_property_option_values') . " WHERE task_id IN ($placeholders)",
            $taskIds
        )->fetchAll();

        foreach ($multiRows as $row) {
            $tid = (int) $row['task_id'];
            $pid = (int) $row['property_id'];
            if (!isset($result[$tid][$pid])) {
                continue;
            }
            $result[$tid][$pid][] = (int) $row['option_id'];
        }

        return $result;
    }

    /** Convenience wrapper for a single task. */
    public function valuesForTask(array $properties, int $taskId): array
    {
        return $this->valuesForTasks($properties, [$taskId])[$taskId] ?? [];
    }

    /**
     * Validate and write a value for one (task, property) pair. Returns
     * the normalized value, ready to send back to the client.
     */
    public function setValue(array $property, int $taskId, mixed $raw): mixed
    {
        $propertyId = (int) $property['id'];

        return match ($property['type']) {
            'text' => $this->setSingle($taskId, $propertyId, 'value_text', $raw === null || $raw === '' ? null : (string) $raw),
            'number' => $this->setSingle($taskId, $propertyId, 'value_number', $this->coerceNumber($raw)),
            'boolean' => $this->setBoolean($taskId, $propertyId, $raw),
            'date' => $this->setSingle($taskId, $propertyId, 'value_date', $this->coerceDate($raw)),
            'select', 'status' => $this->setSingle($taskId, $propertyId, 'value_option_id', $this->coerceOption($property, $raw)),
            'assignee' => $this->setSingle($taskId, $propertyId, 'value_user_id', $this->coerceUser($raw)),
            'multi_select' => $this->setMulti($taskId, $property, is_array($raw) ? $raw : []),
            default => throw new HttpException(422, t('properties.unsupported_type')),
        };
    }

    private function setSingle(int $taskId, int $propertyId, string $column, mixed $value): mixed
    {
        // $column is one of a small internal whitelist (never user input),
        // so interpolating it into the SQL identifier position is safe.
        $sql = 'INSERT INTO ' . $this->db->table('task_property_values')
            . " (task_id, property_id, $column, updated_at) VALUES (:task_id, :property_id, :value, :updated_at) "
            . "ON DUPLICATE KEY UPDATE $column = VALUES($column), updated_at = VALUES(updated_at)";

        $this->db->query($sql, [
            'task_id' => $taskId,
            'property_id' => $propertyId,
            'value' => $value,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $value;
    }

    private function setBoolean(int $taskId, int $propertyId, mixed $raw): ?bool
    {
        $stored = $this->setSingle($taskId, $propertyId, 'value_boolean', $raw === null ? null : ((bool) $raw ? 1 : 0));
        return $stored === null ? null : (bool) $stored;
    }

    private function setMulti(int $taskId, array $property, array $rawOptionIds): array
    {
        $propertyId = (int) $property['id'];
        $validIds = array_column($this->optionsFor($propertyId), 'id');

        $optionIds = [];
        foreach ($rawOptionIds as $raw) {
            $id = (int) $raw;
            if (!in_array($id, $validIds, true)) {
                throw new HttpException(422, t('properties.invalid_option'));
            }
            if (!in_array($id, $optionIds, true)) {
                $optionIds[] = $id;
            }
        }

        $this->db->transaction(function () use ($taskId, $propertyId, $optionIds) {
            $this->db->delete('task_property_option_values', 'task_id = :t AND property_id = :p', ['t' => $taskId, 'p' => $propertyId]);
            foreach ($optionIds as $optionId) {
                $this->db->insert('task_property_option_values', [
                    'task_id' => $taskId,
                    'property_id' => $propertyId,
                    'option_id' => $optionId,
                ]);
            }
        });

        return $optionIds;
    }

    private function coerceNumber(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (!is_numeric($raw)) {
            throw new HttpException(422, t('properties.not_a_number'));
        }
        return (float) $raw;
    }

    private function coerceDate(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (!is_string($raw) || strtotime($raw) === false) {
            throw new HttpException(422, t('properties.not_a_date'));
        }
        return date('Y-m-d', strtotime($raw));
    }

    private function coerceOption(array $property, mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $id = (int) $raw;
        $validIds = array_column($this->optionsFor((int) $property['id']), 'id');
        if (!in_array($id, $validIds, true)) {
            throw new HttpException(422, t('properties.invalid_option'));
        }
        return $id;
    }

    private function coerceUser(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $id = (int) $raw;
        $exists = $this->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->db->table('users') . ' WHERE id = :id', ['id' => $id]);
        if (!$exists) {
            throw new HttpException(422, t('properties.invalid_user'));
        }
        return $id;
    }

    private function optionsFor(int $propertyId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('property_options') . ' WHERE property_id = :pid ORDER BY position ASC',
            ['pid' => $propertyId]
        );
        return array_map($this->formatOption(...), $rows);
    }

    private function normalizeSingleValue(string $type, array $row): mixed
    {
        return match ($type) {
            'text' => $row['value_text'],
            'number' => $row['value_number'] !== null ? (float) $row['value_number'] : null,
            'boolean' => $row['value_boolean'] !== null ? (bool) (int) $row['value_boolean'] : null,
            'date' => $row['value_date'],
            'select', 'status' => $row['value_option_id'] !== null ? (int) $row['value_option_id'] : null,
            'assignee' => $row['value_user_id'] !== null ? (int) $row['value_user_id'] : null,
            default => null,
        };
    }

    private function formatProperty(array $p, array $options): array
    {
        return [
            'id' => (int) $p['id'],
            'project_id' => (int) $p['project_id'],
            'name' => $p['name'],
            'type' => $p['type'],
            'position' => (int) $p['position'],
            'options' => $options,
        ];
    }

    private function formatOption(array $o): array
    {
        return [
            'id' => (int) $o['id'],
            'property_id' => (int) $o['property_id'],
            'label' => $o['label'],
            'color' => $o['color'],
            'category' => $o['category'],
            'position' => (int) $o['position'],
        ];
    }
}
