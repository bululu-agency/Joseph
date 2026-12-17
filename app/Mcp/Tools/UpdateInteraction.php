<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class UpdateInteraction extends Tool
{
    public function name(): string { return 'update_interaction'; }
    public function description(): string { return 'Update a logged CRM interaction (call, email, meeting or note).'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'interaction_id' => ['type' => 'integer'],
                'type' => ['type' => 'string', 'enum' => ['call', 'email', 'meeting', 'note', 'other']],
                'subject' => ['type' => 'string'],
                'body' => ['type' => 'string'],
                'outcome' => ['type' => 'string', 'enum' => ['positive', 'neutral', 'negative']],
                'duration_min' => ['type' => 'integer'],
                'occurred_at' => ['type' => 'string'],
                'next_action' => ['type' => 'string'],
                'next_action_at' => ['type' => 'string'],
            ],
            'required' => ['interaction_id'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $id = (int) $args['interaction_id'];
        $projectId = $this->app->crm->interactionProjectId($id);
        if ($projectId === null) {
            throw new \RuntimeException('Interaction not found.');
        }
        $this->requireProjectAccess($ctx, $projectId, write: true);
        $updated = $this->app->crm->updateInteraction($id, array_diff_key($args, ['interaction_id' => true]));
        return $this->textResult(sprintf('Updated interaction #%d.', $id), ['interaction' => $updated]);
    }
}
