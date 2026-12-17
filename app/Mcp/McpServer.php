<?php

declare(strict_types=1);

namespace Joseph\Mcp;

use Joseph\App;

/**
 * Dispatches JSON-RPC methods to the right handler. See blueprint §17.6.
 */
final class McpServer
{
    private ToolRegistry $tools;

    public function __construct(private App $app)
    {
        $this->tools = new ToolRegistry($app);
    }

    public function handle(string $method, array $params, McpContext $ctx): array
    {
        return match ($method) {
            'initialize' => $this->initialize($params, $ctx),
            'ping' => [],
            'tools/list' => ['tools' => $this->tools->all($ctx)],
            'tools/call' => $this->toolsCall($params, $ctx),
            'resources/list' => $this->resourcesList($ctx),
            'resources/read' => $this->resourcesRead($params, $ctx),
            'prompts/list' => $this->promptsList(),
            'prompts/get' => $this->promptsGet($params, $ctx),
            default => throw new JsonRpcException(JsonRpc::METHOD_NOT_FOUND, "Unknown method: {$method}"),
        };
    }

    public function toolName(string $method, array $params): ?string
    {
        return $method === 'tools/call' ? ($params['name'] ?? null) : null;
    }

    private function initialize(array $params, McpContext $ctx): array
    {
        $clientInfo = $params['clientInfo'] ?? [];
        $ctx->clientInfo = trim(($clientInfo['name'] ?? 'unknown') . '/' . ($clientInfo['version'] ?? '0'));

        if ($ctx->tokenId !== null) {
            $this->app->db->update('mcp_tokens', ['last_client' => $ctx->clientInfo], 'id = :id', ['id' => $ctx->tokenId]);
        }

        return [
            'protocolVersion' => '2025-06-18',
            'serverInfo' => ['name' => 'joseph', 'version' => $this->app->vite->version()],
            'capabilities' => ['tools' => new \stdClass(), 'resources' => new \stdClass(), 'prompts' => new \stdClass()],
            'instructions' => 'Joseph is a Kanban and lightweight CRM app. Use list_projects to find projects, '
                . 'get_board to see a project\'s columns and tasks, and create_task/update_task/move_task to act on them. '
                . 'CRM projects additionally expose contacts, interactions, and pipeline metrics.',
        ];
    }

    private function toolsCall(array $params, McpContext $ctx): array
    {
        $name = $params['name'] ?? null;
        if (!is_string($name)) {
            throw new JsonRpcException(JsonRpc::INVALID_PARAMS, 'name is required');
        }
        $arguments = $params['arguments'] ?? [];
        return $this->tools->call($name, is_array($arguments) ? $arguments : [], $ctx);
    }

    private function resourcesList(McpContext $ctx): array
    {
        $projects = $this->app->projects->listForUser($ctx->user);
        $resources = [];
        foreach ($projects as $p) {
            if (!$ctx->canAccessProject((int) $p['id'])) {
                continue;
            }
            $resources[] = [
                'uri' => 'joseph://projects/' . $p['id'],
                'name' => $p['name'] . ' (board)',
                'mimeType' => 'application/json',
            ];
            if ($p['type'] === 'crm') {
                $resources[] = [
                    'uri' => 'joseph://projects/' . $p['id'] . '/metrics',
                    'name' => $p['name'] . ' (pipeline metrics)',
                    'mimeType' => 'application/json',
                ];
            }
        }
        return ['resources' => $resources];
    }

    private function resourcesRead(array $params, McpContext $ctx): array
    {
        $uri = (string) ($params['uri'] ?? '');
        if (preg_match('#^joseph://projects/(\d+)/metrics$#', $uri, $m) === 1) {
            $projectId = (int) $m[1];
            $this->assertAccess($ctx, $projectId);
            $payload = $this->app->crm->pipelineMetrics($projectId);
        } elseif (preg_match('#^joseph://projects/(\d+)$#', $uri, $m) === 1) {
            $projectId = (int) $m[1];
            $this->assertAccess($ctx, $projectId);
            $payload = $this->app->board->load($projectId, [
                'edit' => $this->app->gate->canEditProject($projectId),
                'manage' => $this->app->gate->canManageProject($projectId),
            ]);
        } else {
            throw new JsonRpcException(JsonRpc::INVALID_PARAMS, "Unknown resource: {$uri}");
        }

        return ['contents' => [[
            'uri' => $uri,
            'mimeType' => 'application/json',
            'text' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]]];
    }

    private function promptsList(): array
    {
        return ['prompts' => [
            ['name' => 'daily_standup', 'description' => 'Summarize what moved in a project since yesterday.', 'arguments' => [['name' => 'project_id', 'required' => true]]],
            ['name' => 'pipeline_review', 'description' => 'List stale CRM deals and overdue follow-ups.', 'arguments' => [['name' => 'project_id', 'required' => true]]],
        ]];
    }

    private function promptsGet(array $params, McpContext $ctx): array
    {
        $name = $params['name'] ?? '';
        $projectId = (int) ($params['arguments']['project_id'] ?? 0);
        $this->assertAccess($ctx, $projectId);

        if ($name === 'daily_standup') {
            $tasks = $this->app->db->fetchAll(
                'SELECT t.title, a.type, a.created_at FROM ' . $this->app->db->table('task_activity') . ' a '
                . 'JOIN ' . $this->app->db->table('tasks') . ' t ON t.id = a.task_id '
                . "WHERE t.project_id = :pid AND a.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) ORDER BY a.created_at DESC",
                ['pid' => $projectId]
            );
            $lines = array_map(static fn ($r) => "- {$r['title']}: {$r['type']} at {$r['created_at']}", $tasks);
            $text = "Summarize what moved on this board in the last 24 hours:\n" . implode("\n", $lines);
        } elseif ($name === 'pipeline_review') {
            $metrics = $this->app->crm->pipelineMetrics($projectId);
            $text = 'Review this CRM pipeline and flag deals needing attention. Metrics: ' . json_encode($metrics);
        } else {
            throw new JsonRpcException(JsonRpc::INVALID_PARAMS, "Unknown prompt: {$name}");
        }

        return ['messages' => [['role' => 'user', 'content' => ['type' => 'text', 'text' => $text]]]];
    }

    private function assertAccess(McpContext $ctx, int $projectId): void
    {
        if (!$ctx->canAccessProject($projectId) || !$this->app->gate->canViewProject($projectId)) {
            throw new \RuntimeException('You do not have access to that project.');
        }
    }
}
