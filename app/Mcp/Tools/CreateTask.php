<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class CreateTask extends Tool
{
    public function name(): string { return 'create_task'; }
    public function description(): string { return 'Create a new task (or CRM deal) in a project.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'project_id' => ['type' => 'integer'],
                'title' => ['type' => 'string'],
                'column_id' => ['type' => 'integer', 'description' => 'Defaults to the first column when omitted'],
                'description' => ['type' => 'string'],
                'assignee_id' => ['type' => 'integer'],
                'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high', 'urgent']],
                'due_date' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                'label_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                'at' => ['type' => 'string', 'enum' => ['top', 'bottom']],
            ],
            'required' => ['project_id', 'title'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId, write: true);

        $columnId = $args['column_id'] ?? null;
        if ($columnId === null) {
            $columns = $this->app->columns->listForProject($projectId);
            if ($columns === []) {
                throw new \RuntimeException('That project has no columns.');
            }
            $columnId = (int) $columns[0]['id'];
        }

        $data = $args;
        $data['column_id'] = $columnId;

        $task = $this->app->tasks->create($projectId, (int) $ctx->user['id'], $data, $ctx->source, $ctx->agentRunId);
        return $this->textResult(sprintf('Created task #%d: "%s".', $task['id'], $task['title']), ['task' => $task]);
    }
}
