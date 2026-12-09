<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class SetTaskProperty extends Tool
{
    public function name(): string { return 'set_task_property'; }
    public function description(): string { return 'Set a custom property value on a task. value depends on the property type: text/number/boolean/date (YYYY-MM-DD), an option id (select/status), an array of option ids (multi_select), or a user id (assignee). null clears it.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['task_id' => ['type' => 'integer'], 'property_id' => ['type' => 'integer'], 'value' => []],
            'required' => ['task_id', 'property_id', 'value'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $task = $this->app->tasks->find((int) $args['task_id']);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);
        $property = $this->app->properties->find((int) $args['property_id']);
        if ((int) $property['project_id'] !== (int) $task['project_id']) {
            throw new \RuntimeException('That property belongs to a different project.');
        }
        $value = $this->app->properties->setValue($property, (int) $task['id'], $args['value']);
        $this->app->events->emit('task.property_changed', [
            'project' => ['id' => (int) $task['project_id']],
            'actor' => ['id' => (int) $ctx->user['id']],
            'data' => ['task_id' => (int) $task['id'], 'property' => ['id' => (int) $property['id'], 'name' => $property['name'], 'type' => $property['type']], 'value' => $value],
        ]);
        return $this->textResult(sprintf('Set "%s" on task #%d.', $property['name'], $task['id']), ['value' => $value]);
    }
}
