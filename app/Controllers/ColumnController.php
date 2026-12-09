<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;
use Joseph\Core\Validator;

final class ColumnController extends Controller
{
    public function store(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $v = Validator::make($this->request->all(), [
            'name' => 'required|string|max:100',
            'color' => 'nullable|hex_color',
            'wip_limit' => 'nullable|int|min:1',
            'wip_mode' => 'nullable|in:soft,hard',
            'is_done' => 'nullable',
            'crm_stage' => 'nullable|in:open,won,lost',
        ]);

        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $column = $this->app->columns->create($projectId, $v->validated());
        return $this->json(['column' => $column]);
    }

    public function update(array $params): Response
    {
        $id = (int) $params['id'];
        $column = $this->app->columns->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $column['project_id']));

        $v = Validator::make($this->request->all(), [
            'name' => 'nullable|string|max:100',
            'color' => 'nullable|hex_color',
            'wip_limit' => 'nullable|int|min:1',
            'wip_mode' => 'nullable|in:soft,hard',
            'is_done' => 'nullable',
            'crm_stage' => 'nullable|in:open,won,lost',
        ]);

        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $updated = $this->app->columns->update($id, $this->request->all());
        return $this->json(['column' => $updated]);
    }

    public function destroy(array $params): Response
    {
        $id = (int) $params['id'];
        $column = $this->app->columns->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $column['project_id']));

        $moveTo = $this->request->input('move_to');
        $this->app->columns->delete($id, $moveTo !== null ? (int) $moveTo : null);
        return $this->json(['deleted' => true]);
    }

    public function reorder(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $orderedIds = $this->request->input('ordered_ids', []);
        $this->app->columns->reorder($projectId, is_array($orderedIds) ? $orderedIds : []);
        return $this->json(['columns' => $this->app->columns->listForProject($projectId)]);
    }
}
