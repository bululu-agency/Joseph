<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class SearchTasks extends Tool
{
    public function name(): string { return 'search_tasks'; }
    public function description(): string { return 'Search tasks across a project (or all accessible projects) by text, assignee, column, priority or due date.'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'project_id' => ['type' => 'integer'],
                'query' => ['type' => 'string'],
                'assignee_id' => ['type' => 'integer'],
                'column_id' => ['type' => 'integer'],
                'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high', 'urgent']],
                'due_before' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                'overdue' => ['type' => 'boolean'],
                'limit' => ['type' => 'integer', 'maximum' => 100],
            ],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        if (!empty($args['project_id'])) {
            $this->requireProjectAccess($ctx, (int) $args['project_id']);
        }
        $tasks = $this->app->tasks->search($args);
        $tasks = array_values(array_filter($tasks, fn ($t) => $ctx->canAccessProject((int) $t['project_id'])));
        return $this->textResult(sprintf('%d task(s) matched.', count($tasks)), ['tasks' => $tasks]);
    }
}
