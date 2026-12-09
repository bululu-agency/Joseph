<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class ListProperties extends Tool
{
    public function name(): string { return 'list_properties'; }
    public function description(): string { return 'List a project\'s custom task properties (fields), with their types and select options. Use before set_task_property.'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['project_id' => ['type' => 'integer']], 'required' => ['project_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $id = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $id);
        $properties = $this->app->properties->listForProject($id);
        return $this->textResult(sprintf('%d propert(ies).', count($properties)), ['properties' => $properties]);
    }
}
