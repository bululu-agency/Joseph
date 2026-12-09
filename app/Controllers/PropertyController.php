<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;
use Joseph\Core\Validator;

/**
 * JSON API for the Notion-style custom property catalog (properties +
 * their options) and per-task property values. See PropertyService.
 */
final class PropertyController extends Controller
{
    public function index(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($projectId));

        return $this->json(['properties' => $this->app->properties->listForProject($projectId)]);
    }

    public function store(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $v = Validator::make($this->request->all(), [
            'name' => 'required|string|max:100',
            'type' => 'required|string',
        ]);
        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $property = $this->app->properties->create($projectId, $v->validated());
        return $this->json(['property' => $property]);
    }

    public function update(array $params): Response
    {
        $id = (int) $params['id'];
        $property = $this->app->properties->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $property['project_id']));

        $v = Validator::make($this->request->all(), [
            'name' => 'nullable|string|max:100',
        ]);
        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $updated = $this->app->properties->update($id, $v->validated());
        return $this->json(['property' => $updated]);
    }

    public function destroy(array $params): Response
    {
        $id = (int) $params['id'];
        $property = $this->app->properties->find($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $property['project_id']));

        $this->app->properties->delete($id);
        return $this->json(['deleted' => true]);
    }

    public function reorder(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $orderedIds = $this->request->input('ordered_ids', []);
        $this->app->properties->reorder($projectId, is_array($orderedIds) ? $orderedIds : []);
        return $this->json(['properties' => $this->app->properties->listForProject($projectId)]);
    }

    public function storeOption(array $params): Response
    {
        $propertyId = (int) $params['id'];
        $property = $this->app->properties->find($propertyId);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $property['project_id']));

        $v = Validator::make($this->request->all(), [
            'label' => 'required|string|max:100',
            'color' => 'nullable|hex_color',
            'category' => 'nullable|in:todo,in_progress,done',
        ]);
        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $option = $this->app->properties->createOption($propertyId, $v->validated());
        return $this->json(['option' => $option]);
    }

    public function updateOption(array $params): Response
    {
        $id = (int) $params['id'];
        $option = $this->app->properties->findOption($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $option['property_project_id']));

        $v = Validator::make($this->request->all(), [
            'label' => 'nullable|string|max:100',
            'color' => 'nullable|hex_color',
            'category' => 'nullable|in:todo,in_progress,done',
        ]);
        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $updated = $this->app->properties->updateOption($id, $this->request->all());
        return $this->json(['option' => $updated]);
    }

    public function destroyOption(array $params): Response
    {
        $id = (int) $params['id'];
        $option = $this->app->properties->findOption($id);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $option['property_project_id']));

        $this->app->properties->deleteOption($id);
        return $this->json(['deleted' => true]);
    }

    public function reorderOptions(array $params): Response
    {
        $propertyId = (int) $params['id'];
        $property = $this->app->properties->find($propertyId);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $property['project_id']));

        $orderedIds = $this->request->input('ordered_ids', []);
        $this->app->properties->reorderOptions($propertyId, is_array($orderedIds) ? $orderedIds : []);

        $options = $this->app->properties->listForProject((int) $property['project_id']);
        $match = array_values(array_filter($options, static fn (array $p) => $p['id'] === $propertyId));
        return $this->json(['options' => $match[0]['options'] ?? []]);
    }

    public function setValue(array $params): Response
    {
        $taskId = (int) $params['id'];
        $propertyId = (int) $params['propertyId'];

        $task = $this->app->tasks->find($taskId);
        $property = $this->app->properties->find($propertyId);

        if ((int) $property['project_id'] !== (int) $task['project_id']) {
            return $this->jsonError(t('properties.other_project'), 422);
        }
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $task['project_id']));

        $value = $this->request->input('value');
        $normalized = $this->app->properties->setValue($property, $taskId, $value);

        $this->app->events->emit('task.property_changed', [
            'project' => ['id' => (int) $task['project_id']],
            'actor' => ['id' => $this->userId()],
            'data' => [
                'task_id' => $taskId,
                'property' => ['id' => (int) $property['id'], 'name' => $property['name'], 'type' => $property['type']],
                'value' => $normalized,
            ],
        ]);

        return $this->json(['property_id' => $propertyId, 'value' => $normalized]);
    }
}
