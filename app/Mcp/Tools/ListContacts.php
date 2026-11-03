<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class ListContacts extends Tool
{
    public function name(): string { return 'list_contacts'; }
    public function description(): string { return 'List (or search) the CRM contacts of a project.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['project_id' => ['type' => 'integer'], 'query' => ['type' => 'string']],
            'required' => ['project_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId);
        $contacts = $this->app->crm->contacts($projectId, (string) ($args['query'] ?? ''));
        return $this->textResult(sprintf('%d contact(s).', count($contacts)), ['contacts' => $contacts]);
    }
}
