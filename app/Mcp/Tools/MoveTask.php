<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class MoveTask extends Tool
{
    public function name(): string { return 'move_task'; }
    public function description(): string { return 'Move a task to a different column, or reorder it within its column (changes priority). A column at its hard WIP limit returns an error instead of moving.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'task_id' => ['type' => 'integer'],
                'column_id' => ['type' => 'integer'],
                'position' => ['type' => 'string', 'description' => '"top", "bottom", or "after:<task_id>"'],
            ],
            'required' => ['task_id', 'column_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $taskId = (int) $args['task_id'];
        $task = $this->app->tasks->find($taskId);
        $this->requireProjectAccess($ctx, (int) $task['project_id'], write: true);

        $beforeId = null;
        $afterId = null;
        $position = $args['position'] ?? 'bottom';
        if ($position === 'top') {
            $beforeId = $this->firstTaskIdInColumn((int) $args['column_id']);
        } elseif (str_starts_with((string) $position, 'after:')) {
            $afterId = (int) substr((string) $position, 6);
        }

        $result = $this->app->tasks->move($taskId, (int) $ctx->user['id'], (int) $args['column_id'], $beforeId, $afterId, $ctx->source, $ctx->agentRunId);
        return $this->textResult(sprintf('Moved task #%d.', $taskId), $result);
    }

    private function firstTaskIdInColumn(int $columnId): ?int
    {
        $id = $this->app->db->fetchColumn(
            'SELECT id FROM ' . $this->app->db->table('tasks') . ' WHERE column_id = :c ORDER BY position ASC LIMIT 1',
            ['c' => $columnId]
        );
        return $id !== false ? (int) $id : null;
    }
}
