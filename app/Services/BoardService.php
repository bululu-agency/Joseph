<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Builds the single JSON payload the Board island needs: project, members,
 * labels, columns (with WIP state), and tasks. A handful of queries, no
 * N+1 loops.
 */
final class BoardService
{
    public function __construct(
        private Database $db,
        private ColumnService $columns,
        private CrmService $crm,
        private PropertyService $properties
    ) {
    }

    public function load(int $projectId, array $permissions): array
    {
        $project = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('projects') . ' WHERE id = :id', ['id' => $projectId]);
        if ($project === null) {
            throw new HttpException(404, t('projects.not_found'));
        }

        $members = $this->db->fetchAll(
            'SELECT u.id, u.name FROM ' . $this->db->table('users') . ' u '
            . 'JOIN ' . $this->db->table('project_members') . ' m ON m.user_id = u.id '
            . 'WHERE m.project_id = :pid ORDER BY u.name ASC',
            ['pid' => $projectId]
        );
        foreach ($members as &$m) {
            $m['initials'] = $this->initials($m['name']);
        }

        $labels = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('labels') . ' WHERE project_id = :pid ORDER BY name ASC',
            ['pid' => $projectId]
        );

        $columns = $this->columns->listForProject($projectId);

        $tasks = $this->db->fetchAll(
            'SELECT t.*, c.name AS crm_contact_name FROM ' . $this->db->table('tasks') . ' t '
            . 'LEFT JOIN ' . $this->db->table('crm_contacts') . ' c ON c.id = t.crm_contact_id '
            . 'WHERE t.project_id = :pid ORDER BY t.column_id ASC, t.position ASC',
            ['pid' => $projectId]
        );

        $taskIds = array_column($tasks, 'id');
        $labelsByTask = $this->labelIdsByTask($taskIds);
        $commentCounts = $this->commentCountsByTask($taskIds);
        $properties = $this->properties->listForProject($projectId);
        $propertyValuesByTask = $this->properties->valuesForTasks($properties, $taskIds);
        $today = date('Y-m-d');

        $formattedTasks = [];
        foreach ($tasks as $t) {
            $formattedTasks[] = [
                'id' => (int) $t['id'],
                'column_id' => (int) $t['column_id'],
                'position' => (int) $t['position'],
                'title' => $t['title'],
                'priority' => $t['priority'],
                'assignee_id' => $t['assignee_id'] !== null ? (int) $t['assignee_id'] : null,
                'creator_id' => (int) $t['creator_id'],
                'due_date' => $t['due_date'],
                'label_ids' => $labelsByTask[$t['id']] ?? [],
                'comment_count' => $commentCounts[$t['id']] ?? 0,
                'is_overdue' => $t['due_date'] !== null && $t['due_date'] < $today && $t['completed_at'] === null,
                'deal_value' => $t['deal_value'] !== null ? (float) $t['deal_value'] : null,
                'opportunity_cost' => $t['opportunity_cost'] !== null ? (float) $t['opportunity_cost'] : null,
                'probability' => $t['probability'] !== null ? (int) $t['probability'] : null,
                'expected_close' => $t['expected_close'],
                'crm_contact' => $t['crm_contact_id'] !== null ? ['id' => (int) $t['crm_contact_id'], 'name' => $t['crm_contact_name']] : null,
                'properties' => $propertyValuesByTask[(int) $t['id']] ?? [],
            ];
        }

        $payload = [
            'project' => [
                'id' => (int) $project['id'],
                'name' => $project['name'],
                'slug' => $project['slug'],
                'description' => $project['description'],
                'type' => $project['type'],
                'currency' => $project['currency'],
                'color' => $project['color'],
                'is_archived' => (bool) $project['is_archived'],
            ],
            'permissions' => $permissions,
            'members' => $members,
            'labels' => $labels,
            'columns' => $columns,
            'properties' => $properties,
            'tasks' => $formattedTasks,
        ];

        if ($project['type'] === 'crm') {
            $payload['metrics'] = $this->crm->pipelineMetrics($projectId);
        }

        return $payload;
    }

    private function labelIdsByTask(array $taskIds): array
    {
        if ($taskIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $rows = $this->db->query(
            'SELECT task_id, label_id FROM ' . $this->db->table('task_labels') . ' WHERE task_id IN (' . $placeholders . ')',
            $taskIds
        )->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['task_id']][] = (int) $row['label_id'];
        }
        return $result;
    }

    private function commentCountsByTask(array $taskIds): array
    {
        if ($taskIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $rows = $this->db->query(
            'SELECT task_id, COUNT(*) AS c FROM ' . $this->db->table('comments')
            . ' WHERE task_id IN (' . $placeholders . ') GROUP BY task_id',
            $taskIds
        )->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $result[$row['task_id']] = (int) $row['c'];
        }
        return $result;
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        $parts = array_filter($parts);
        if ($parts === []) {
            return '?';
        }
        $first = mb_substr($parts[0], 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last);
    }
}
