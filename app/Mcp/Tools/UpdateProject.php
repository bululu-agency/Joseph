<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class UpdateProject extends Tool
{
    public function name(): string { return 'update_project'; }
    public function description(): string { return 'Rename or edit a project, or archive/restore it. Project owner or admin only.'; }
    public function requiredScope(): string { return 'write'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'project_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'color' => ['type' => 'string'],
                'currency' => ['type' => 'string'],
                'archived' => ['type' => 'boolean', 'description' => 'true archives, false restores'],
            ],
            'required' => ['project_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $id = (int) $args['project_id'];
        if (!$ctx->canAccessProject($id)) {
            throw new \RuntimeException('This token is not authorized for that project.');
        }
        $this->app->projects->find($id);
        if (!$this->app->gate->canManageProject($id)) {
            throw new \RuntimeException('Only the project owner or an admin can change project settings.');
        }
        $fields = array_intersect_key($args, array_flip(['name', 'description', 'color', 'currency']));
        $project = $this->app->projects->update($id, $fields);
        if (array_key_exists('archived', $args)) {
            $this->app->projects->archive($id, (bool) $args['archived']);
        }
        return $this->textResult(sprintf('Updated project #%d "%s".', $id, $project['name']));
    }
}
