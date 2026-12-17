<?php

declare(strict_types=1);

namespace Joseph\Mcp;

/**
 * Everything a tool handler needs to know about who is calling it.
 */
final class McpContext
{
    public function __construct(
        public readonly array $user,
        public readonly ?int $tokenId,
        public readonly array $scopes,
        public readonly ?array $allowedProjectIds,
        public string $clientInfo = '',
        public readonly string $source = 'mcp',
        public readonly ?int $agentRunId = null
    ) {
    }

    public static function forAgent(array $user, int $projectId, array $scopes, int $runId): self
    {
        return new self($user, null, $scopes, [$projectId], 'agent', 'agent', $runId);
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }

    public function canAccessProject(int $projectId): bool
    {
        return $this->allowedProjectIds === null || in_array($projectId, $this->allowedProjectIds, true);
    }
}
