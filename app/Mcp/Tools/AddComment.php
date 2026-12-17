<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class AddComment extends Tool
{
    public function name(): string { return 'add_comment'; }
    public function description(): string { return 'Add a comment to a task.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['task_id' => ['type' => 'integer'], 'body' => ['type' => 'string']],
            'required' => ['task_id', 'body'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $taskId = (int) $args['task_id'];
        $task = $this->app->tasks->find($taskId);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);

        $comment = $this->app->tasks->addComment($taskId, (int) $ctx->user['id'], (string) $args['body'], $ctx->source, $ctx->agentRunId);
        return $this->textResult(sprintf('Commented on task #%d.', $taskId), ['comment' => $comment]);
    }
}
