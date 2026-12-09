<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class UpdateColumn extends Tool
{
    public function name(): string { return 'update_column'; }
    public function description(): string { return 'Rename or reconfigure a column: name, colour, WIP limit/mode, done flag, or CRM stage.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'column_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'color' => ['type' => 'string', 'description' => 'Hex color like #3B82F6'],
                'wip_limit' => ['type' => ['integer', 'null']],
                'wip_mode' => ['type' => 'string', 'enum' => ['soft', 'hard']],
                'is_done' => ['type' => 'boolean'],
                'crm_stage' => ['type' => 'string', 'enum' => ['open', 'won', 'lost']],
            ],
            'required' => ['column_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $column = $this->app->columns->find((int) $args['column_id']);
        $this->requireProjectAccess($ctx, (int) $column['project_id'], write: true);
        $data = $args;
        unset($data['column_id']);
        $updated = $this->app->columns->update((int) $column['id'], $data);
        return $this->textResult(sprintf('Updated column "%s".', $updated['name']), ['column' => $updated]);
    }
}
