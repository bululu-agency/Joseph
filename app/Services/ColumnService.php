<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Column CRUD, reordering, and WIP-state computation.
 */
final class ColumnService
{
    public function __construct(private Database $db, private ?EventBus $events = null)
    {
    }

    private function emit(string $event, int $projectId, array $column): void
    {
        $this->events?->emit($event, ['project' => ['id' => $projectId], 'data' => ['column' => $column]]);
    }

    public function find(int $id): array
    {
        $column = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('columns') . ' WHERE id = :id', ['id' => $id]);
        if ($column === null) {
            throw new HttpException(404, t('columns.not_found'));
        }
        return $column;
    }

    public function listForProject(int $projectId): array
    {
        $columns = $this->db->fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' t WHERE t.column_id = c.id) AS task_count '
            . 'FROM ' . $this->db->table('columns') . ' c WHERE c.project_id = :pid ORDER BY c.position ASC',
            ['pid' => $projectId]
        );

        foreach ($columns as &$column) {
            $column['wip_state'] = $this->wipState((int) $column['task_count'], $column['wip_limit'] !== null ? (int) $column['wip_limit'] : null);
        }

        return $columns;
    }

    public function create(int $projectId, array $data): array
    {
        $position = (int) $this->db->fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM ' . $this->db->table('columns') . ' WHERE project_id = :pid',
            ['pid' => $projectId]
        );

        $id = $this->db->insert('columns', [
            'project_id' => $projectId,
            'name' => $data['name'],
            'color' => $data['color'] ?? '#9CA3AF',
            'position' => $position,
            'wip_limit' => $data['wip_limit'] ?? null,
            'wip_mode' => $data['wip_mode'] ?? 'soft',
            'is_done' => !empty($data['is_done']) ? 1 : 0,
            'crm_stage' => $data['crm_stage'] ?? 'open',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $column = $this->find($id);
        $this->emit('column.created', $projectId, $column);
        return $column;
    }

    public function update(int $id, array $data): array
    {
        $allowed = array_intersect_key($data, array_flip(['name', 'color', 'wip_limit', 'wip_mode', 'is_done', 'crm_stage']));
        if (array_key_exists('is_done', $allowed)) {
            $allowed['is_done'] = !empty($allowed['is_done']) ? 1 : 0;
        }
        if ($allowed !== []) {
            $this->db->update('columns', $allowed, 'id = :id', ['id' => $id]);
        }
        $column = $this->find($id);
        if ($allowed !== []) {
            $this->emit('column.updated', (int) $column['project_id'], $column);
        }
        return $column;
    }

    public function reorder(int $projectId, array $orderedIds): void
    {
        $this->db->transaction(function () use ($projectId, $orderedIds) {
            foreach ($orderedIds as $position => $id) {
                $this->db->update(
                    'columns',
                    ['position' => $position],
                    'id = :id AND project_id = :pid',
                    ['id' => (int) $id, 'pid' => $projectId]
                );
            }
        });
    }

    public function delete(int $id, ?int $moveTasksToColumnId): void
    {
        $taskCount = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :id',
            ['id' => $id]
        );

        $column = $this->find($id);
        $remaining = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('columns') . ' WHERE project_id = :pid',
            ['pid' => $column['project_id']]
        );
        if ($remaining <= 1) {
            throw new HttpException(422, t('columns.keep_one'));
        }

        if ($taskCount > 0) {
            if ($moveTasksToColumnId === null) {
                throw new HttpException(422, t('columns.not_empty'));
            }
            $maxPos = (int) $this->db->fetchColumn(
                'SELECT COALESCE(MAX(position), 0) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :id',
                ['id' => $moveTasksToColumnId]
            );
            $this->db->query(
                'UPDATE ' . $this->db->table('tasks') . ' SET column_id = :target, position = position + :offset WHERE column_id = :id',
                ['target' => $moveTasksToColumnId, 'offset' => $maxPos + 1000, 'id' => $id]
            );
        }

        $this->db->delete('columns', 'id = :id', ['id' => $id]);
        $this->emit('column.deleted', (int) $column['project_id'], $column);
    }

    public function wipState(int $count, ?int $limit): string
    {
        if ($limit === null) {
            return 'ok';
        }
        if ($count > $limit) {
            return 'exceeded';
        }
        if ($count === $limit) {
            return 'warning';
        }
        return 'ok';
    }
}
