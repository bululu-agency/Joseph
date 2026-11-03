<?php

declare(strict_types=1);

namespace Joseph\Mcp;

use Joseph\Core\Database;

final class McpLogger
{
    public function __construct(private Database $db, private bool $logBodies = false)
    {
    }

    public function record(
        ?McpContext $ctx,
        string $method,
        ?string $tool,
        string $outcome,
        int $durationMs,
        array $extra = []
    ): void {
        $this->db->insert('mcp_requests', [
            'token_id' => $ctx?->tokenId,
            'user_id' => $ctx?->user['id'] ?? null,
            'method' => $method,
            'tool_name' => $tool,
            'project_id' => $extra['project_id'] ?? null,
            'task_id' => $extra['task_id'] ?? null,
            'outcome' => $outcome,
            'error_message' => $extra['error'] ?? null,
            'duration_ms' => $durationMs,
            'ip' => $extra['ip'] ?? null,
            'client' => $ctx?->clientInfo,
            'request_body' => $this->logBodies ? $this->truncate($extra['request'] ?? null) : null,
            'response_body' => $this->logBodies ? $this->truncate($extra['response'] ?? null) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function prune(int $days): int
    {
        return $this->db->delete(
            'mcp_requests',
            'created_at < :cutoff',
            ['cutoff' => date('Y-m-d H:i:s', time() - $days * 86400)]
        );
    }

    private function truncate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        return mb_substr($value, 0, 8192);
    }
}
