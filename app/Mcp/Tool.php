<?php

declare(strict_types=1);

namespace Joseph\Mcp;

use Joseph\App;

/**
 * Base for every MCP tool. Tool handlers never contain business logic —
 * they map arguments onto an existing Service call and format the result.
 */
abstract class Tool
{
    public function __construct(protected App $app)
    {
    }

    abstract public function name(): string;

    abstract public function description(): string;

    /** JSON Schema object describing the tool's input. */
    abstract public function inputSchema(): array;

    /** read | write | crm — see §17.5 scopes. */
    public function requiredScope(): string
    {
        return 'read';
    }

    public function annotations(): array
    {
        return [
            'readOnlyHint' => $this->requiredScope() === 'read',
            'destructiveHint' => false,
            'idempotentHint' => false,
        ];
    }

    public function mutates(): bool
    {
        if ($this->requiredScope() === 'read') {
            return false;
        }
        return preg_match('/^(list|get|search)_/', $this->name()) !== 1;
    }

    public function destructive(): bool
    {
        return (bool) ($this->annotations()['destructiveHint'] ?? false);
    }

    public function agentEnabled(): bool
    {
        return true;
    }

    /** @return string[] project types (task|crm) the tool applies to */
    public function projectTypes(): array
    {
        return $this->requiredScope() === 'crm' ? ['crm'] : ['task', 'crm'];
    }

    /**
     * @return array{text: string, data?: array}
     */
    abstract public function handle(array $args, McpContext $ctx): array;

    protected function textResult(string $text, array $data = []): array
    {
        return ['text' => $text, 'data' => $data];
    }

    protected function requireProjectAccess(McpContext $ctx, int $projectId, bool $write = false): void
    {
        if (!$ctx->canAccessProject($projectId)) {
            throw new \RuntimeException('This token is not authorized for that project.');
        }
        $allowed = $write
            ? $this->app->gate->canEditProject($projectId)
            : $this->app->gate->canViewProject($projectId);
        if (!$allowed) {
            throw new \RuntimeException('You do not have access to that project.');
        }
    }
}
