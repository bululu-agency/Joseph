<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class ListColumns extends Tool
{
    public function name(): string { return 'list_columns'; }
    public function description(): string { return 'List the columns (stages) of a project with WIP limits and current counts.'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['project_id' => ['type' => 'integer']], 'required' => ['project_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId);
        $columns = $this->app->columns->listForProject($projectId);
        return $this->textResult(sprintf('%d column(s).', count($columns)), ['columns' => $columns]);
    }
}
