<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class UpdateContact extends Tool
{
    public function name(): string { return 'update_contact'; }
    public function description(): string { return 'Update fields of an existing CRM contact. Only the given fields change.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'contact_id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'company' => ['type' => 'string'],
                'email' => ['type' => 'string'],
                'phone' => ['type' => 'string'],
                'notes' => ['type' => 'string'],
            ],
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
        $this->requireProjectAccess($ctx, (int) $contact['project_id'], write: true);
        $fields = array_diff_key($args, ['contact_id' => true]);
        $updated = $this->app->crm->updateContact((int) $contact['id'], $fields);
        return $this->textResult(sprintf('Updated contact #%d "%s".', $updated['id'], $updated['name']), ['contact' => $updated]);
    }
}
