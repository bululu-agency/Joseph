<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class AssignTask extends Tool
{
    public function name(): string { return 'assign_task'; }
    public function description(): string { return 'Assign (or unassign, with assignee_id null) a task to a user.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['task_id' => ['type' => 'integer'], 'assignee_id' => ['type' => ['integer', 'null']]],
            'required' => ['task_id', 'assignee_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $taskId = (int) $args['task_id'];
        $task = $this->app->tasks->find($taskId);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);

        $updated = $this->app->tasks->update($taskId, (int) $ctx->user['id'], ['assignee_id' => $args['assignee_id']], $ctx->source, $ctx->agentRunId);
        return $this->textResult(
            $args['assignee_id'] !== null ? sprintf('Assigned task #%d.', $taskId) : sprintf('Unassigned task #%d.', $taskId),
            ['task' => $updated]
        );
    }
}
