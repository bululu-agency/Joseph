<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class ListMembers extends Tool
{
    public function name(): string { return 'list_members'; }
    public function description(): string { return 'List the members of a project and their effective role.'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['project_id' => ['type' => 'integer']], 'required' => ['project_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId);
        $members = $this->app->projects->members($projectId);
        return $this->textResult(sprintf('%d member(s).', count($members)), ['members' => $members]);
    }
}
