<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class LogInteraction extends Tool
{
    public function name(): string { return 'log_interaction'; }
    public function description(): string { return 'Log a sales interaction (call, email, meeting, or note) on a CRM deal.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'task_id' => ['type' => 'integer'],
                'type' => ['type' => 'string', 'enum' => ['call', 'email', 'meeting', 'note', 'other']],
                'subject' => ['type' => 'string'],
                'body' => ['type' => 'string'],
                'outcome' => ['type' => 'string', 'enum' => ['positive', 'neutral', 'negative']],
                'duration_min' => ['type' => 'integer'],
                'occurred_at' => ['type' => 'string', 'description' => 'YYYY-MM-DD HH:MM:SS, defaults to now'],
                'next_action' => ['type' => 'string'],
                'next_action_at' => ['type' => 'string'],
            ],
            'required' => ['task_id', 'type'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $taskId = (int) $args['task_id'];
        $task = $this->app->tasks->find($taskId);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);

        $interaction = $this->app->crm->logInteraction($taskId, (int) $ctx->user['id'], $args, $ctx->source, $ctx->agentRunId);
        return $this->textResult(sprintf('Logged a %s on task #%d.', $interaction['type'], $taskId), ['interaction' => $interaction]);
    }
}
