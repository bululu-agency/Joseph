<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Task CRUD, drag-and-drop move/reorder (gapped-integer positions), and
 * comments. This is where the "priority by drag" behaviour lives (§9.3).
 */
final class TaskService
{
    public function __construct(private Database $db, private ColumnService $columns, private EventBus $events)
    {
    }

    public function find(int $id): array
    {
        $task = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('tasks') . ' WHERE id = :id', ['id' => $id]);
        if ($task === null) {
            throw new HttpException(404, t('tasks.not_found'));
        }
        return $task;
    }

    public function create(int $projectId, int $creatorId, array $data, string $source = 'web', ?int $agentRunId = null): array
    {
        $columnId = (int) $data['column_id'];
        $at = $data['at'] ?? 'bottom';
        $this->assertColumnInProject($this->columns->find($columnId), $projectId);

        $position = $at === 'top'
            ? (int) $this->db->fetchColumn('SELECT COALESCE(MIN(position), 1000) - 1000 FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c', ['c' => $columnId])
            : (int) $this->db->fetchColumn('SELECT COALESCE(MAX(position), 0) + 1000 FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c', ['c' => $columnId]);

        $id = $this->db->insert('tasks', [
            'project_id' => $projectId,
            'column_id' => $columnId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'position' => $position,
            'priority' => $data['priority'] ?? 'normal',
            'assignee_id' => $data['assignee_id'] ?? null,
            'creator_id' => $creatorId,
            'due_date' => $data['due_date'] ?? null,
            'crm_contact_id' => $data['crm_contact_id'] ?? null,
            'deal_value' => $data['deal_value'] ?? null,
            'opportunity_cost' => $data['opportunity_cost'] ?? null,
            'probability' => $data['probability'] ?? null,
            'expected_close' => $data['expected_close'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (!empty($data['label_ids'])) {
            $this->syncLabels($id, $data['label_ids']);
        }

        $this->logActivity($id, $creatorId, 'created', [], $source, $agentRunId);

        $task = $this->find($id);
        $column = $this->columns->find($columnId);

        $this->events->emit('task.created', [
            'project' => ['id' => $task['project_id']],
            'actor' => $this->actorInfo($creatorId),
            'source' => $source,
            'task' => $task,
            'column' => $column,
        ]);

        if (!empty($task['assignee_id'])) {
            $this->emitAssigned($task, $column, $creatorId, null);
        }

        return $task;
    }

    public function update(int $taskId, int $actorId, array $data, string $source = 'web', ?int $agentRunId = null): array
    {
        $before = $this->find($taskId);
        if (isset($data['column_id']) && (int) $data['column_id'] !== (int) $before['column_id']) {
            $this->assertColumnInProject($this->columns->find((int) $data['column_id']), (int) $before['project_id']);
        }
        $allowed = array_intersect_key($data, array_flip([
            'title', 'description', 'assignee_id', 'priority', 'due_date', 'column_id',
            'crm_contact_id', 'deal_value', 'opportunity_cost', 'probability', 'expected_close',
        ]));

        if ($allowed !== []) {
            $this->db->update('tasks', $allowed, 'id = :id', ['id' => $taskId]);
        }

        if (array_key_exists('label_ids', $data)) {
            $this->syncLabels($taskId, $data['label_ids'] ?? []);
        }

        $after = $this->find($taskId);

        $changes = [];
        foreach ($allowed as $field => $value) {
            if ((string) ($before[$field] ?? '') !== (string) ($value ?? '')) {
                $changes[$field] = ['from' => $before[$field] ?? null, 'to' => $value];
            }
        }
        if ($changes !== []) {
            $this->logActivity($taskId, $actorId, 'updated', ['changes' => $changes], $source, $agentRunId);
            $this->events->emit('task.updated', [
                'project' => ['id' => $after['project_id']],
                'actor' => $this->actorInfo($actorId),
                'source' => $source,
                'task' => $after,
                'changes' => $changes,
            ]);
        }

        $assigneeChanged = array_key_exists('assignee_id', $allowed) && (string) ($before['assignee_id'] ?? '') !== (string) ($allowed['assignee_id'] ?? '');
        if ($assigneeChanged && !empty($after['assignee_id'])) {
            $column = $this->columns->find((int) $after['column_id']);
            $this->emitAssigned($after, $column, $actorId, $before['assignee_id'] ?? null);
        }

        return $after;
    }

    public function delete(int $taskId): void
    {
        $task = $this->find($taskId);
        $this->db->delete('tasks', 'id = :id', ['id' => $taskId]);
        $this->events->emit('task.deleted', [
            'project' => ['id' => $task['project_id']],
            'data' => ['task_id' => $task['id'], 'title' => $task['title'], 'column_id' => $task['column_id']],
        ]);
    }

    /**
     * Drag-and-drop move, including "drag up/down within the same column"
     * which is how task priority is changed. See blueprint §9.3.
     */
    public function move(int $taskId, int $actorId, int $toColumnId, ?int $beforeTaskId, ?int $afterTaskId, string $source = 'web', ?int $agentRunId = null): array
    {
        return $this->db->transaction(function () use ($taskId, $actorId, $toColumnId, $beforeTaskId, $afterTaskId, $source, $agentRunId) {
            $task = $this->find($taskId);
            $fromColumnId = (int) $task['column_id'];
            $isColumnChange = $fromColumnId !== $toColumnId;

            $toColumn = $this->columns->find($toColumnId);
            $this->assertColumnInProject($toColumn, (int) $task['project_id']);
            $fromColumn = $isColumnChange ? $this->columns->find($fromColumnId) : $toColumn;

            if ($isColumnChange && $toColumn['wip_limit'] !== null && $toColumn['wip_mode'] === 'hard') {
                $count = (int) $this->db->fetchColumn(
                    'SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c',
                    ['c' => $toColumnId]
                );
                if ($count >= (int) $toColumn['wip_limit']) {
                    throw new HttpException(422, t('tasks.wip_reached', [
                        'column' => $toColumn['name'],
                        'limit' => (int) $toColumn['wip_limit'],
                    ]));
                }
            }

            $newPosition = $this->computePosition($toColumnId, $taskId, $beforeTaskId, $afterTaskId);

            $update = ['column_id' => $toColumnId, 'position' => $newPosition];

            if ($isColumnChange) {
                if ((bool) $toColumn['is_done']) {
                    $update['completed_at'] = date('Y-m-d H:i:s');
                } elseif ((bool) $fromColumn['is_done']) {
                    $update['completed_at'] = null;
                }

                if ($toColumn['crm_stage'] !== 'open') {
                    $update['closed_at'] = date('Y-m-d H:i:s');
                } elseif ($fromColumn['crm_stage'] !== 'open') {
                    $update['closed_at'] = null;
                }
            }

            $this->db->update('tasks', $update, 'id = :id', ['id' => $taskId]);
            $task = $this->find($taskId);

            if ($isColumnChange) {
                $this->logActivity($taskId, $actorId, 'moved', [
                    'from_column_id' => $fromColumnId,
                    'to_column_id' => $toColumnId,
                ], $source, $agentRunId);

                $actor = $this->actorInfo($actorId);
                $this->events->emit('task.moved', [
                    'project' => ['id' => $task['project_id']],
                    'actor' => $actor,
                    'source' => $source,
                    'task' => $task,
                    'column' => $toColumn,
                    'from_column' => $fromColumn,
                    'to_column' => $toColumn,
                ]);

                $newCount = (int) $this->db->fetchColumn(
                    'SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c',
                    ['c' => $toColumnId]
                );

                if ($toColumn['wip_limit'] !== null) {
                    if ($newCount === (int) $toColumn['wip_limit']) {
                        $this->events->emit('column.wip_reached', [
                            'project' => ['id' => $task['project_id']],
                            'data' => ['column' => $toColumn, 'task_count' => $newCount],
                        ]);
                    } elseif ($newCount > (int) $toColumn['wip_limit']) {
                        $this->events->emit('column.wip_exceeded', [
                            'project' => ['id' => $task['project_id']],
                            'data' => ['column' => $toColumn, 'task_count' => $newCount],
                        ]);
                    }
                }

                if ($toColumn['crm_stage'] === 'won') {
                    $this->events->emit('deal.won', ['project' => ['id' => $task['project_id']], 'data' => ['task' => $task]]);
                } elseif ($toColumn['crm_stage'] === 'lost') {
                    $this->events->emit('deal.lost', ['project' => ['id' => $task['project_id']], 'data' => ['task' => $task]]);
                }
            } else {
                $this->logActivity($taskId, $actorId, 'reordered', ['position' => $newPosition], $source, $agentRunId);
            }

            $fromCount = (int) $this->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c', ['c' => $fromColumnId]);
            $toCount = (int) $this->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c', ['c' => $toColumnId]);

            return [
                'task' => $task,
                'columns' => [
                    ['id' => $fromColumnId, 'task_count' => $fromCount, 'wip_state' => $this->columns->wipState($fromCount, $fromColumn['wip_limit'] !== null ? (int) $fromColumn['wip_limit'] : null)],
                    ['id' => $toColumnId, 'task_count' => $toCount, 'wip_state' => $this->columns->wipState($toCount, $toColumn['wip_limit'] !== null ? (int) $toColumn['wip_limit'] : null)],
                ],
            ];
        });
    }

    private function computePosition(int $columnId, int $movingTaskId, ?int $beforeTaskId, ?int $afterTaskId): int
    {
        $prevPos = $afterTaskId !== null
            ? $this->db->fetchColumn('SELECT position FROM ' . $this->db->table('tasks') . ' WHERE id = :id AND column_id = :c', ['id' => $afterTaskId, 'c' => $columnId])
            : null;
        $nextPos = $beforeTaskId !== null
            ? $this->db->fetchColumn('SELECT position FROM ' . $this->db->table('tasks') . ' WHERE id = :id AND column_id = :c', ['id' => $beforeTaskId, 'c' => $columnId])
            : null;

        $prevPos = $prevPos !== false && $prevPos !== null ? (int) $prevPos : null;
        $nextPos = $nextPos !== false && $nextPos !== null ? (int) $nextPos : null;

        if ($prevPos === null && $nextPos === null) {
            $count = (int) $this->db->fetchColumn(
                'SELECT COUNT(*) FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c AND id != :id',
                ['c' => $columnId, 'id' => $movingTaskId]
            );
            return $count === 0 ? 1000 : ($count + 1) * 1000;
        }

        if ($prevPos === null) {
            return $nextPos - 1000;
        }

        if ($nextPos === null) {
            return $prevPos + 1000;
        }

        if ($nextPos - $prevPos < 2) {
            $this->renormalize($columnId);
            return $this->computePosition($columnId, $movingTaskId, $beforeTaskId, $afterTaskId);
        }

        return intdiv($prevPos + $nextPos, 2);
    }

    private function renormalize(int $columnId): void
    {
        $tasks = $this->db->fetchAll(
            'SELECT id FROM ' . $this->db->table('tasks') . ' WHERE column_id = :c ORDER BY position ASC, id ASC',
            ['c' => $columnId]
        );
        foreach ($tasks as $i => $t) {
            $this->db->update('tasks', ['position' => ($i + 1) * 1000], 'id = :id', ['id' => $t['id']]);
        }
    }

    public function addComment(int $taskId, int $userId, string $body, string $source = 'web', ?int $agentRunId = null): array
    {
        $id = $this->db->insert('comments', [
            'task_id' => $taskId,
            'user_id' => $userId,
            'body' => $body,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $comment = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('comments') . ' WHERE id = :id', ['id' => $id]);

        $this->logActivity($taskId, $userId, 'commented', ['comment_id' => $id], $source, $agentRunId);

        $task = $this->find($taskId);
        $actor = $this->actorInfo($userId);
        $this->events->emit('comment.added', [
            'project' => ['id' => $task['project_id']],
            'actor' => $actor,
            'source' => $source,
            'task' => $task,
            'comment' => $comment,
        ]);

        return $comment;
    }

    public function comments(int $taskId): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, u.name AS user_name FROM ' . $this->db->table('comments') . ' c '
            . 'LEFT JOIN ' . $this->db->table('users') . ' u ON u.id = c.user_id '
            . 'WHERE c.task_id = :tid ORDER BY c.created_at ASC',
            ['tid' => $taskId]
        );
    }

    public function activity(int $taskId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT a.*, u.name AS actor_name FROM ' . $this->db->table('task_activity') . ' a '
            . 'LEFT JOIN ' . $this->db->table('users') . ' u ON u.id = a.actor_id '
            . 'WHERE a.task_id = :tid ORDER BY a.created_at ASC',
            ['tid' => $taskId]
        );
        foreach ($rows as &$row) {
            $row['payload'] = $row['payload'] !== null ? json_decode((string) $row['payload'], true) : null;
        }
        return $rows;
    }

    /**
     * Open (not-done-column) tasks across a set of projects, enriched
     * with project/column display fields — used by the Home dashboard's
     * "Open tasks" list so it needs no further round trips.
     */
    public function openForUser(array $projectIds, int $limit = 8): array
    {
        if ($projectIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
        $params = array_values($projectIds);
        $params[] = $limit;

        return $this->db->fetchAll(
            'SELECT t.id, t.title, t.priority, t.assignee_id, t.due_date, '
            . 'p.id AS project_id, p.name AS project_name, p.color AS project_color, '
            . 'c.id AS column_id, c.name AS column_name, '
            . 'u.name AS assignee_name '
            . 'FROM ' . $this->db->table('tasks') . ' t '
            . 'JOIN ' . $this->db->table('columns') . ' c ON c.id = t.column_id '
            . 'JOIN ' . $this->db->table('projects') . ' p ON p.id = t.project_id '
            . 'LEFT JOIN ' . $this->db->table('users') . ' u ON u.id = t.assignee_id '
            . 'WHERE c.is_done = 0 AND t.project_id IN (' . $placeholders . ') '
            . 'ORDER BY t.due_date IS NULL, t.due_date ASC, t.position ASC LIMIT ?',
            $params
        );
    }

    public function search(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        // Callers pass the projects the current user (and API token) may see.
        // An empty list means "nothing", never "everything".
        if (array_key_exists('project_ids', $filters)) {
            $ids = array_values(array_map('intval', (array) $filters['project_ids']));
            if ($ids === []) {
                return [];
            }
            $where[] = 't.project_id IN (' . implode(',', $ids) . ')';
        }
        if (!empty($filters['project_id'])) {
            $where[] = 't.project_id = :project_id';
            $params['project_id'] = $filters['project_id'];
        }
        if (!empty($filters['assignee_id'])) {
            $where[] = 't.assignee_id = :assignee_id';
            $params['assignee_id'] = $filters['assignee_id'];
        }
        if (!empty($filters['column_id'])) {
            $where[] = 't.column_id = :column_id';
            $params['column_id'] = $filters['column_id'];
        }
        if (!empty($filters['priority'])) {
            $where[] = 't.priority = :priority';
            $params['priority'] = $filters['priority'];
        }
        if (!empty($filters['query'])) {
            // Distinct placeholders: native prepared statements reject a reused name.
            $where[] = '(t.title LIKE :q_title OR t.description LIKE :q_desc)';
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $filters['query']) . '%';
            $params['q_title'] = $like;
            $params['q_desc'] = $like;
        }
        if (!empty($filters['due_before'])) {
            $where[] = 't.due_date <= :due_before';
            $params['due_before'] = $filters['due_before'];
        }
        if (!empty($filters['overdue'])) {
            $where[] = 't.due_date < CURDATE() AND t.completed_at IS NULL';
        }

        $limit = min(100, (int) ($filters['limit'] ?? 50));

        return $this->db->fetchAll(
            'SELECT t.* FROM ' . $this->db->table('tasks') . ' t WHERE ' . implode(' AND ', $where)
            . ' ORDER BY t.due_date IS NULL, t.due_date ASC, t.position ASC LIMIT ' . $limit,
            $params
        );
    }

    private function assertColumnInProject(array $column, int $projectId): void
    {
        if ((int) $column['project_id'] !== $projectId) {
            throw new HttpException(422, t('tasks.column_other_project'));
        }
    }

    private function syncLabels(int $taskId, array $labelIds): void
    {
        $this->db->delete('task_labels', 'task_id = :id', ['id' => $taskId]);
        foreach ($labelIds as $labelId) {
            $this->db->insert('task_labels', ['task_id' => $taskId, 'label_id' => (int) $labelId]);
        }
    }

    private function logActivity(int $taskId, int $actorId, string $type, array $payload, string $source, ?int $agentRunId = null): void
    {
        $this->db->insert('task_activity', [
            'task_id' => $taskId,
            'actor_id' => $actorId,
            'type' => $type,
            'payload' => $payload !== [] ? json_encode($payload) : null,
            'source' => $source,
            'agent_run_id' => $agentRunId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function emitAssigned(array $task, array $column, int $actorId, ?int $previousAssigneeId): void
    {
        $actor = $this->actorInfo($actorId);
        $this->events->emit('task.assigned', [
            'project' => ['id' => $task['project_id']],
            'actor' => $actor,
            'task' => $task,
            'column' => $column,
            'previous_assignee_id' => $previousAssigneeId,
        ]);
    }

    private function actorInfo(int $actorId): array
    {
        $row = $this->db->fetchOne('SELECT id, name FROM ' . $this->db->table('users') . ' WHERE id = :id', ['id' => $actorId]);
        return $row ?: ['id' => $actorId, 'name' => 'Unknown'];
    }
}
