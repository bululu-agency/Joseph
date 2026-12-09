<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class DeleteColumn extends Tool
{
    public function name(): string { return 'delete_column'; }
    public function description(): string { return 'Delete a column. A column that still has tasks needs move_tasks_to (another column of the same project). A project must keep at least one column.'; }
    public function requiredScope(): string { return 'write'; }

    public function annotations(): array
    {
        return ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => false];
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['column_id' => ['type' => 'integer'], 'move_tasks_to' => ['type' => 'integer']],
            'required' => ['column_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $column = $this->app->columns->find((int) $args['column_id']);
        $this->requireProjectAccess($ctx, (int) $column['project_id'], write: true);

        $target = isset($args['move_tasks_to']) ? (int) $args['move_tasks_to'] : null;
        if ($target !== null && (int) $this->app->columns->find($target)['project_id'] !== (int) $column['project_id']) {
            throw new \RuntimeException('move_tasks_to must be a column of the same project.');
        }
        $this->app->columns->delete((int) $column['id'], $target);
        return $this->textResult(sprintf('Deleted column "%s".', $column['name']));
    }
}
