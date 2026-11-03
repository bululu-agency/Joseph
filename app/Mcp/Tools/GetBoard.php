<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class GetBoard extends Tool
{
    public function name(): string { return 'get_board'; }
    public function description(): string { return 'Get the full board for a project: columns, WIP state, and every task.'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['project_id' => ['type' => 'integer']], 'required' => ['project_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId);

        $permissions = [
            'edit' => $this->app->gate->canEditProject($projectId),
            'manage' => $this->app->gate->canManageProject($projectId),
        ];
        $board = $this->app->board->load($projectId, $permissions);

        return $this->textResult(
            sprintf('Board "%s" has %d column(s) and %d task(s).', $board['project']['name'], count($board['columns']), count($board['tasks'])),
            $board
        );
    }
}
