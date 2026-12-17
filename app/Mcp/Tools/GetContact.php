<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class GetContact extends Tool
{
    public function name(): string { return 'get_contact'; }
    public function description(): string { return 'Get a CRM contact by id.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['contact_id' => ['type' => 'integer']],
            'required' => ['contact_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $contact = $this->app->crm->findContact((int) $args['contact_id']);
        if ($contact === null) {
            throw new \RuntimeException('Contact not found.');
        }
        $this->requireProjectAccess($ctx, (int) $contact['project_id']);
        return $this->textResult(sprintf('Contact #%d "%s".', $contact['id'], $contact['name']), ['contact' => $contact]);
    }
}
