<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class CreateProject extends Tool
{
    public function name(): string { return 'create_project'; }
    public function description(): string { return 'Create a Kanban task board (type "task") or a CRM sales pipeline (type "crm") with its default columns. Not available to tokens restricted to specific projects.'; }
    public function requiredScope(): string { return 'write'; }

    public function agentEnabled(): bool { return false; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'type' => ['type' => 'string', 'enum' => ['task', 'crm']],
                'description' => ['type' => 'string'],
                'color' => ['type' => 'string', 'description' => 'Hex color like #3B82F6'],
                'currency' => ['type' => 'string', 'description' => '3-letter code, CRM pipelines'],
            ],
            'required' => ['name', 'type'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        if ($ctx->allowedProjectIds !== null) {
            throw new \RuntimeException('This token is restricted to specific projects and cannot create new ones.');
        }
        if (!\Joseph\Auth\Role::atLeast($ctx->user['role'], \Joseph\Auth\Role::COLLABORATOR)) {
            throw new \RuntimeException('Your role cannot create projects.');
        }
        if (!in_array($args['type'], ['task', 'crm'], true) || trim((string) $args['name']) === '') {
            throw new \RuntimeException('name is required and type must be "task" or "crm".');
        }
        $p = $this->app->projects->create(
            (int) $ctx->user['id'], trim((string) $args['name']), $args['type'],
            $args['description'] ?? null, $args['color'] ?? '#3B82F6', $args['currency'] ?? 'USD'
        );
        return $this->textResult(sprintf('Created %s project #%d "%s".', $p['type'], $p['id'], $p['name']), ['project' => ['id' => (int) $p['id'], 'name' => $p['name'], 'type' => $p['type']]]);
    }
}
