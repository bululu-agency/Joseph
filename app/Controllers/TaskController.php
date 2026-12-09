<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;
use Joseph\Core\Validator;

final class TaskController extends Controller
{
    public function store(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $v = Validator::make($this->request->all(), [
            'column_id' => 'required|int',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assignee_id' => 'nullable|int',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'due_date' => 'nullable|date',
            'at' => 'nullable|in:top,bottom',
            // CRM-only fields (harmless on a task project; just stay null)
            'crm_contact_id' => 'nullable|int',
            'deal_value' => 'nullable|decimal',
            'opportunity_cost' => 'nullable|decimal',
            'probability' => 'nullable|int|min:0|max:100',
            'expected_close' => 'nullable|date',
        ]);

        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $data = $v->validated();
        $data['label_ids'] = $this->request->input('label_ids', []);

        $task = $this->app->tasks->create($projectId, $this->userId(), $data);
        $column = $this->app->columns->find((int) $task['column_id']);

        return $this->json(['task' => $this->formatTask($task), 'column' => [
            'id' => (int) $column['id'],
            'task_count' => (int) $this->app->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->app->db->table('tasks') . ' WHERE column_id = :c', ['c' => $column['id']]),
            'wip_state' => $this->app->columns->wipState(
                (int) $this->app->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->app->db->table('tasks') . ' WHERE column_id = :c', ['c' => $column['id']]),
                $column['wip_limit'] !== null ? (int) $column['wip_limit'] : null
            ),
        ]]);
    }

    public function show(array $params): Response
    {
        $id = (int) $params['id'];
        $task = $this->app->tasks->find($id);
        $this->app->gate->authorize($this->app->gate->canViewProject((int) $task['project_id']));

        $comments = $this->app->tasks->comments($id);
        $activity = $this->app->tasks->activity($id);

        $project = $this->app->projects->find((int) $task['project_id']);
        $interactions = $project['type'] === 'crm' ? $this->app->crm->interactions($id) : [];

        $properties = $this->app->properties->listForProject((int) $task['project_id']);
        $values = $this->app->properties->valuesForTask($properties, $id);

        $formatted = $this->formatTask($task);
        if ($task['crm_contact_id'] !== null) {
            $contact = $this->app->db->fetchOne(
                'SELECT id, name, company FROM ' . $this->app->db->table('crm_contacts') . ' WHERE id = :id',
                ['id' => (int) $task['crm_contact_id']]
            );
            $formatted['crm_contact'] = $contact !== null ? ['id' => (int) $contact['id'], 'name' => $contact['name'], 'company' => $contact['company']] : null;
        }

        return $this->json([
            'task' => $formatted,
            'comments' => $comments,
            'activity' => $activity,
            'interactions' => $interactions,
            'properties' => $properties,
            'values' => $values,
        ]);
    }

    public function update(array $params): Response
    {
        $id = (int) $params['id'];
        $task = $this->app->tasks->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $task['project_id']));

        $fields = $this->request->all();
        unset($fields['_token']);

        $updated = $this->app->tasks->update($id, $this->userId(), $fields);
        return $this->json(['task' => $this->formatTask($updated)]);
    }

    public function destroy(array $params): Response
    {
        $id = (int) $params['id'];
        $task = $this->app->tasks->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $task['project_id']));

        $this->app->tasks->delete($id);
        return $this->json(['deleted' => true]);
    }

    public function move(array $params): Response
    {
        $id = (int) $params['id'];
        $task = $this->app->tasks->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $task['project_id']));

        $toColumnId = (int) $this->request->input('column_id');
        $beforeId = $this->request->input('before_task_id');
        $afterId = $this->request->input('after_task_id');

        $result = $this->app->tasks->move(
            $id,
            $this->userId(),
            $toColumnId,
            $beforeId !== null ? (int) $beforeId : null,
            $afterId !== null ? (int) $afterId : null
        );

        return $this->json([
            'task' => $this->formatTask($result['task']),
            'columns' => $result['columns'],
        ]);
    }

    public function comment(array $params): Response
    {
        $id = (int) $params['id'];
        $task = $this->app->tasks->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $task['project_id']));

        $body = trim((string) $this->request->input('body', ''));
        if ($body === '') {
            return $this->jsonError(t('tasks.comment_empty'), 422);
        }

        $comment = $this->app->tasks->addComment($id, $this->userId(), $body);
        return $this->json(['comment' => $comment]);
    }

    public function storeLabel(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $name = trim((string) $this->request->input('name', ''));
        $color = (string) $this->request->input('color', '#6B7280');
        if ($name === '') {
            return $this->jsonError(t('tasks.label_required'), 422);
        }

        $labelId = $this->app->db->insert('labels', [
            'project_id' => $projectId,
            'name' => $name,
            'color' => $color,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $label = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('labels') . ' WHERE id = :id', ['id' => $labelId]);
        return $this->json(['label' => $label]);
    }

    public function search(array $params): Response
    {
        $filters = $this->request->all();
        if (!empty($filters['project_id'])) {
            $this->app->gate->authorize($this->app->gate->canViewProject((int) $filters['project_id']));
        }
        $filters['project_ids'] = $this->app->projects->visibleIds($this->app->auth->user(), $this->app->apiContext);
        $tasks = $this->app->tasks->search($filters);
        return $this->json(['tasks' => array_map($this->formatTask(...), $tasks)]);
    }

    private function formatTask(array $task): array
    {
        $task['id'] = (int) $task['id'];
        $task['project_id'] = (int) $task['project_id'];
        $task['column_id'] = (int) $task['column_id'];
        $task['assignee_id'] = $task['assignee_id'] !== null ? (int) $task['assignee_id'] : null;
        $task['creator_id'] = (int) $task['creator_id'];
        return $task;
    }
}
