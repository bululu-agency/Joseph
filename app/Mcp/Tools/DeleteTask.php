<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class DeleteTask extends Tool
{
    public function name(): string { return 'delete_task'; }
    public function description(): string { return 'Permanently delete a task or CRM deal. This cannot be undone.'; }
    public function requiredScope(): string { return 'write'; }

    public function annotations(): array
    {
        return ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => true];
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['task_id' => ['type' => 'integer']], 'required' => ['task_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $task = $this->app->tasks->find((int) $args['task_id']);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);
        $this->app->tasks->delete((int) $task['id']);
        return $this->textResult(sprintf('Deleted task #%d "%s".', $task['id'], $task['title']));
    }
}
