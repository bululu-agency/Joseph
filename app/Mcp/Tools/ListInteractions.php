<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class ListInteractions extends Tool
{
    public function name(): string { return 'list_interactions'; }
    public function description(): string { return 'List the interaction history (calls, emails, meetings, notes) of a CRM deal, newest first.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['task_id' => ['type' => 'integer']], 'required' => ['task_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $taskId = (int) $args['task_id'];
        $task = $this->app->tasks->find($taskId);
        $this->requireProjectAccess($ctx, (int) $task['project_id']);

        $interactions = $this->app->crm->interactions($taskId);
        return $this->textResult(sprintf('%d interaction(s).', count($interactions)), ['interactions' => $interactions]);
    }
}
