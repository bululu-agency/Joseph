<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class WhoAmI extends Tool
{
    public function name(): string { return 'whoami'; }
    public function description(): string { return 'Return the identity, role and scopes of the agent token making this request.'; }
    public function inputSchema(): array { return ['type' => 'object', 'properties' => new \stdClass(), 'additionalProperties' => false]; }

    public function handle(array $args, McpContext $ctx): array
    {
        $projects = $this->app->projects->listForUser($ctx->user);
        return $this->textResult(
            sprintf('You are %s (%s), with scopes: %s.', $ctx->user['name'], $ctx->user['role'], implode(', ', $ctx->scopes)),
            [
                'id' => (int) $ctx->user['id'],
                'name' => $ctx->user['name'],
                'role' => $ctx->user['role'],
                'scopes' => $ctx->scopes,
                'allowed_projects' => $ctx->allowedProjectIds,
                'visible_projects' => array_map(static fn ($p) => ['id' => (int) $p['id'], 'name' => $p['name']], $projects),
            ]
        );
    }
}
