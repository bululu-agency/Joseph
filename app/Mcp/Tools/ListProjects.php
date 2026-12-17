<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class ListProjects extends Tool
{
    public function name(): string { return 'list_projects'; }
    public function description(): string { return 'List projects (Kanban boards or CRM pipelines) the current user can see.'; }

    public function agentEnabled(): bool { return false; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'type' => ['type' => 'string', 'enum' => ['task', 'crm']],
                'include_archived' => ['type' => 'boolean'],
            ],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projects = $this->app->projects->listForUser($ctx->user, !empty($args['include_archived']));
        if (!empty($args['type'])) {
            $projects = array_values(array_filter($projects, static fn ($p) => $p['type'] === $args['type']));
        }
        $projects = array_values(array_filter($projects, fn ($p) => $ctx->canAccessProject((int) $p['id'])));

        $summary = array_map(function ($p) {
            $columns = $this->app->columns->listForProject((int) $p['id']);
            return [
                'id' => (int) $p['id'],
                'name' => $p['name'],
                'type' => $p['type'],
                'is_archived' => (bool) $p['is_archived'],
                'columns' => array_map(static fn ($c) => ['id' => (int) $c['id'], 'name' => $c['name'], 'task_count' => (int) $c['task_count']], $columns),
            ];
        }, $projects);

        return $this->textResult(sprintf('%d project(s) visible to you.', count($summary)), ['projects' => $summary]);
    }
}
