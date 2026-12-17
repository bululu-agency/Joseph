<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class UpdateTask extends Tool
{
    public function name(): string { return 'update_task'; }
    public function description(): string { return 'Update fields on an existing task: title, description, priority, due date, labels, or CRM deal fields.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'task_id' => ['type' => 'integer'],
                'title' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high', 'urgent']],
                'due_date' => ['type' => ['string', 'null']],
                'label_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                'deal_value' => ['type' => 'number'],
                'opportunity_cost' => ['type' => 'number'],
                'probability' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'expected_close' => ['type' => ['string', 'null']],
                'crm_contact_id' => ['type' => ['integer', 'null']],
            ],
            'required' => ['task_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $taskId = (int) $args['task_id'];
        $task = $this->app->tasks->find($taskId);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);

        $fields = $args;
        unset($fields['task_id']);

        $updated = $this->app->tasks->update($taskId, (int) $ctx->user['id'], $fields, $ctx->source, $ctx->agentRunId);
        return $this->textResult(sprintf('Updated task #%d.', $taskId), ['task' => $updated]);
    }
}
