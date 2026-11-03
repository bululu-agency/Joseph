<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class CreateContact extends Tool
{
    public function name(): string { return 'create_contact'; }
    public function description(): string { return 'Create a new CRM contact in a project.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'project_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'company' => ['type' => 'string'],
                'email' => ['type' => 'string'],
                'phone' => ['type' => 'string'],
                'notes' => ['type' => 'string'],
            ],
            'required' => ['project_id', 'name'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId, write: true);
        $contact = $this->app->crm->createContact($projectId, (int) $ctx->user['id'], $args);
        return $this->textResult(sprintf('Created contact "%s".', $contact['name']), ['contact' => $contact]);
    }
}
