<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class CreateColumn extends Tool
{
    public function name(): string { return 'create_column'; }
    public function description(): string { return 'Create a new column (stage) on a project board.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'project_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'color' => ['type' => 'string', 'description' => 'Hex color like #3B82F6'],
                'wip_limit' => ['type' => ['integer', 'null']],
                'wip_mode' => ['type' => 'string', 'enum' => ['soft', 'hard']],
                'is_done' => ['type' => 'boolean'],
                'crm_stage' => ['type' => 'string', 'enum' => ['open', 'won', 'lost']],
            ],
            'required' => ['project_id', 'name'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId, write: true);

        $data = $args;
        unset($data['project_id']);
        $column = $this->app->columns->create($projectId, $data);
        return $this->textResult(sprintf('Created column "%s".', $column['name']), ['column' => $column]);
    }
}
