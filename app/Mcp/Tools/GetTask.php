<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class GetTask extends Tool
{
    public function name(): string { return 'get_task'; }
    public function description(): string { return 'Get one task (or CRM deal) with its comments, activity history, and interaction log.'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['task_id' => ['type' => 'integer']], 'required' => ['task_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $task = $this->app->tasks->find((int) $args['task_id']);
        $this->requireProjectAccess($ctx, (int) $task['project_id']);

        $project = $this->app->projects->find((int) $task['project_id']);
        $interactions = $project['type'] === 'crm' ? $this->app->crm->interactions((int) $task['id']) : [];

        return $this->textResult(
            sprintf('Task "%s" in project "%s".', $task['title'], $project['name']),
            [
                'task' => $task,
                'comments' => $this->app->tasks->comments((int) $task['id']),
                'activity' => $this->app->tasks->activity((int) $task['id']),
                'interactions' => $interactions,
            ]
        );
    }
}
