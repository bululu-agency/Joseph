<?php

declare(strict_types=1);

namespace Joseph\Api;

use Joseph\Services\ApiTokenService;
use Joseph\Services\EventCatalog;

/**
 * Builds the OpenAPI 3.0 description of /api/v1. Hand-maintained on
 * purpose: the endpoints mirror the app's own JSON routes, and a human
 * written description of scopes and edge cases beats a generated one.
 */
final class OpenApi
{
    private array $paths = [];

    public function build(string $serverUrl, string $version): array
    {
        $this->paths = [];
        $this->define();

        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Joseph API',
                'version' => $version,
                'description' => $this->intro(),
            ],
            'servers' => [['url' => $serverUrl]],
            'security' => [['bearerAuth' => []]],
            'tags' => array_map(static fn ($n, $d) => ['name' => $n, 'description' => $d], array_keys(self::TAGS), self::TAGS),
            'paths' => $this->paths,
            'components' => [
                'securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'An access token from **Profile → Agent access** (or Settings → API & Agents). Looks like `jp_mcp_…`.']],
                'schemas' => $this->schemas(),
                'responses' => [
                    'Error' => ['description' => 'Error', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
                ],
            ],
        ];
    }

    private const TAGS = [
        'Identity' => 'Who am I, and what can this token do.',
        'Projects' => 'Task boards and CRM pipelines.',
        'Members' => 'Who can see and edit a project.',
        'Columns' => 'Board columns / pipeline stages.',
        'Tasks' => 'Tasks (cards) and CRM deals. Moving a task between columns is how you change its status.',
        'Comments' => 'Discussion on a task.',
        'Properties' => 'Custom fields on tasks.',
        'CRM' => 'Contacts, logged interactions and pipeline metrics. Needs the `crm` scope.',
        'Webhooks' => 'Outbound event notifications. Needs the `admin` scope.',
        'MCP' => 'Model Context Protocol endpoint for AI agents.',
    ];

    private function intro(): string
    {
        $scopes = '';
        foreach (ApiTokenService::SCOPES as $k => $v) {
            $scopes .= "- `{$k}` — {$v}\n";
        }
        return <<<MD
Everything you can do in the Joseph UI, over HTTP.

## Authentication
Send `Authorization: Bearer <token>` on every request. Create tokens under **Profile → Agent access**; admins can create tokens for any user in **Settings → API & Agents**. Requests act **as the token's user**: a token can never do more than its owner can in the UI.

## Scopes
{$scopes}
A token may also be **restricted to specific projects** (task boards and/or CRM pipelines). Anything outside them returns `403`, and listings only include allowed projects.

## Responses
Success: `{"ok": true, "data": {…}}`. Failure: `{"ok": false, "error": "message", "fields": {"field": "problem"}}`.
Rate limit: per token, per minute (default 120) — `429` when exceeded. HTTPS is required in production.

## MCP
The same token works for the MCP server at `POST /api/v1/mcp` (Streamable HTTP, JSON responses). See the **MCP** section.
MD;
    }

    // ---------------------------------------------------------------- helpers

    private function add(string $path, string $method, string $tag, string $summary, array $o = []): void
    {
        $scope = $o['scope'] ?? ($method === 'get' ? 'read' : 'write');
        $op = [
            'tags' => [$tag],
            'summary' => $summary,
            'description' => trim(($o['desc'] ?? '') . "\n\n**Scope:** `{$scope}`"),
            'operationId' => $o['id'] ?? ($method . str_replace(['/', '{', '}', '-'], ['_', '', '', '_'], $path)),
        ];

        $params = [];
        foreach ($o['path'] ?? [] as $name => $desc) {
            $params[] = ['name' => $name, 'in' => 'path', 'required' => true, 'description' => $desc, 'schema' => ['type' => 'integer']];
        }
        foreach ($o['query'] ?? [] as $name => $def) {
            $params[] = ['name' => $name, 'in' => 'query', 'required' => false] + $def;
        }
        if ($params !== []) {
            $op['parameters'] = $params;
        }

        if (isset($o['body'])) {
            $op['requestBody'] = ['required' => true, 'content' => ['application/json' => ['schema' => $o['body']]]];
        }

        $status = (string) ($o['status'] ?? 200);
        $op['responses'] = [
            $status => ['description' => $o['ok'] ?? 'Success', 'content' => ['application/json' => ['schema' => $this->envelope($o['data'] ?? ['type' => 'object'])]]],
            '401' => ['description' => 'Missing, invalid, expired or revoked token', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            '403' => ['description' => 'Token lacks the scope or project access, or the user lacks permission', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            '404' => ['description' => 'Not found', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
            '422' => ['description' => 'Validation failed', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]],
        ];

        $this->paths[$path][$method] = $op;
    }

    private function envelope(array $data): array
    {
        return ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean', 'example' => true], 'data' => $data]];
    }

    private function ref(string $name): array
    {
        return ['$ref' => '#/components/schemas/' . $name];
    }

    private function wrap(string $key, array $schema): array
    {
        return ['type' => 'object', 'properties' => [$key => $schema]];
    }

    private function obj(array $props, array $required = []): array
    {
        $s = ['type' => 'object', 'properties' => $props];
        if ($required !== []) {
            $s['required'] = $required;
        }
        return $s;
    }

    private function int(string $desc = ''): array
    {
        return array_filter(['type' => 'integer', 'description' => $desc]);
    }

    private function str(string $desc = '', ?array $enum = null, ?string $format = null): array
    {
        return array_filter(['type' => 'string', 'description' => $desc, 'enum' => $enum, 'format' => $format]);
    }

    // ------------------------------------------------------------ definitions

    private function define(): void
    {
        $id = ['id' => 'The numeric ID'];
        $project = $this->ref('Project');
        $task = $this->ref('Task');
        $column = $this->ref('Column');

        // Identity
        $this->add('/me', 'get', 'Identity', 'Current user and token', [
            'desc' => 'Returns the user this token acts as, and the token\'s scopes and project restriction (`null` = all projects).',
            'data' => $this->obj(['user' => $this->ref('User'), 'token' => $this->obj(['scopes' => ['type' => 'array', 'items' => ['type' => 'string']], 'project_ids' => ['type' => 'array', 'nullable' => true, 'items' => ['type' => 'integer']]])]),
        ]);

        // Projects
        $this->add('/projects', 'get', 'Projects', 'List projects', [
            'desc' => 'Projects the token\'s user can see, narrowed to the token\'s project restriction.',
            'query' => [
                'type' => ['schema' => $this->str('', ['task', 'crm']), 'description' => 'Only task boards or only CRM pipelines'],
                'include_archived' => ['schema' => ['type' => 'boolean'], 'description' => 'Include archived projects'],
            ],
            'data' => $this->wrap('projects', ['type' => 'array', 'items' => $project]),
        ]);
        $this->add('/projects', 'post', 'Projects', 'Create a project', [
            'desc' => 'Creates a task board or CRM pipeline with its default columns. Not available to project-restricted tokens. Requires the collaborator role or above.',
            'status' => 201,
            'body' => $this->obj([
                'name' => $this->str(), 'type' => $this->str('`task` = Kanban board, `crm` = sales pipeline', ['task', 'crm']),
                'description' => $this->str(), 'color' => $this->str('Hex colour, e.g. `#3B82F6`'), 'currency' => $this->str('3-letter code (CRM)'),
            ], ['name', 'type']),
            'data' => $this->wrap('project', $project),
        ]);
        $this->add('/projects/{id}', 'get', 'Projects', 'Get a project with its columns', [
            'path' => $id, 'data' => $this->wrap('project', $project),
        ]);
        $this->add('/projects/{id}', 'patch', 'Projects', 'Update a project', [
            'desc' => 'Project owner or admin.', 'path' => $id,
            'body' => $this->obj(['name' => $this->str(), 'description' => $this->str(), 'color' => $this->str(), 'currency' => $this->str()]),
            'data' => $this->wrap('project', $project),
        ]);
        $this->add('/projects/{id}', 'delete', 'Projects', 'Delete a project', [
            'desc' => 'Deletes the project and everything in it. Owner or admin. **Irreversible.**', 'path' => $id,
            'data' => $this->obj(['deleted' => ['type' => 'boolean']]),
        ]);
        $this->add('/projects/{id}/archive', 'post', 'Projects', 'Archive or restore a project', [
            'path' => $id, 'body' => $this->obj(['archived' => ['type' => 'boolean', 'default' => true]]),
            'data' => $this->wrap('project', $project),
        ]);
        $this->add('/projects/{id}/board', 'get', 'Projects', 'Full board', [
            'desc' => 'The whole board in one call: project, columns (with WIP state) and every task, ordered as shown in the UI.', 'path' => $id,
            'data' => ['type' => 'object', 'description' => 'Board payload (project, columns[].tasks[], labels, members, metrics)'],
        ]);
        $this->add('/projects/{id}/labels', 'get', 'Projects', 'List labels', ['path' => $id, 'data' => $this->wrap('labels', ['type' => 'array', 'items' => $this->ref('Label')])]);
        $this->add('/projects/{id}/labels', 'post', 'Projects', 'Create a label', [
            'path' => $id, 'body' => $this->obj(['name' => $this->str(), 'color' => $this->str()], ['name']),
            'data' => $this->wrap('label', $this->ref('Label')),
        ]);

        // Members
        $member = $this->ref('Member');
        $this->add('/projects/{id}/members', 'get', 'Members', 'List members', ['path' => $id, 'data' => $this->wrap('members', ['type' => 'array', 'items' => $member])]);
        $this->add('/projects/{id}/members', 'post', 'Members', 'Add a member', [
            'desc' => 'Owner or admin. Omit `role` to inherit the user\'s global role.', 'path' => $id, 'status' => 201,
            'body' => $this->obj(['user_id' => $this->int(), 'role' => $this->str('', ['collaborator', 'viewer'])], ['user_id']),
            'data' => $this->wrap('members', ['type' => 'array', 'items' => $member]),
        ]);
        $this->add('/projects/{id}/members/{userId}', 'delete', 'Members', 'Remove a member', [
            'path' => $id + ['userId' => 'User ID'], 'data' => $this->wrap('members', ['type' => 'array', 'items' => $member]),
        ]);

        // Columns
        $colBody = $this->obj([
            'name' => $this->str(), 'color' => $this->str('Hex colour'), 'wip_limit' => ['type' => 'integer', 'nullable' => true, 'minimum' => 1],
            'wip_mode' => $this->str('`soft` warns, `hard` blocks moves into a full column', ['soft', 'hard']),
            'is_done' => ['type' => 'boolean', 'description' => 'Tasks in this column count as completed'],
            'crm_stage' => $this->str('CRM pipelines: open / won / lost', ['open', 'won', 'lost']),
        ]);
        $this->add('/projects/{id}/columns', 'post', 'Columns', 'Create a column', [
            'path' => $id, 'body' => $colBody + ['required' => ['name']], 'data' => $this->wrap('column', $column),
        ]);
        $this->add('/projects/{id}/columns/reorder', 'post', 'Columns', 'Reorder columns', [
            'path' => $id, 'body' => $this->obj(['ordered_ids' => ['type' => 'array', 'items' => ['type' => 'integer']]], ['ordered_ids']),
            'data' => $this->wrap('columns', ['type' => 'array', 'items' => $column]),
        ]);
        $this->add('/columns/{id}', 'patch', 'Columns', 'Update a column', ['path' => $id, 'body' => $colBody, 'data' => $this->wrap('column', $column)]);
        $this->add('/columns/{id}', 'delete', 'Columns', 'Delete a column', [
            'desc' => 'A project must keep at least one column. A non-empty column needs `move_to`: the column that receives its tasks.', 'path' => $id,
            'body' => $this->obj(['move_to' => $this->int('Column ID to move existing tasks into')]),
            'data' => $this->obj(['deleted' => ['type' => 'boolean']]),
        ]);

        // Tasks
        $taskFields = [
            'title' => $this->str(), 'description' => $this->str('Markdown/plain text'),
            'assignee_id' => ['type' => 'integer', 'nullable' => true], 'priority' => $this->str('', ['low', 'normal', 'high', 'urgent']),
            'due_date' => $this->str('YYYY-MM-DD', null, 'date'), 'label_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
            'crm_contact_id' => ['type' => 'integer', 'nullable' => true, 'description' => 'CRM deals: the contact'],
            'deal_value' => ['type' => 'number', 'nullable' => true, 'description' => 'CRM deals'],
            'opportunity_cost' => ['type' => 'number', 'nullable' => true], 'probability' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
            'expected_close' => $this->str('YYYY-MM-DD', null, 'date'),
        ];
        $this->add('/projects/{id}/tasks', 'post', 'Tasks', 'Create a task', [
            'desc' => 'In a CRM pipeline a "task" is a deal. `column_id` must belong to this project.', 'path' => $id, 'status' => 201,
            'body' => $this->obj(['column_id' => $this->int()] + $taskFields + ['at' => $this->str('Insert position in the column', ['top', 'bottom'])], ['column_id', 'title']),
            'data' => $this->obj(['task' => $task, 'column' => $this->obj(['id' => $this->int(), 'task_count' => $this->int(), 'wip_state' => $this->str()])]),
        ]);
        $this->add('/tasks/search', 'get', 'Tasks', 'Search tasks', [
            'desc' => 'Searches only projects the token can see.',
            'query' => [
                'project_id' => ['schema' => ['type' => 'integer']], 'query' => ['schema' => ['type' => 'string'], 'description' => 'Matches title and description'],
                'assignee_id' => ['schema' => ['type' => 'integer']], 'column_id' => ['schema' => ['type' => 'integer']],
                'priority' => ['schema' => ['type' => 'string', 'enum' => ['low', 'normal', 'high', 'urgent']]],
                'due_before' => ['schema' => ['type' => 'string', 'format' => 'date']], 'overdue' => ['schema' => ['type' => 'boolean']],
                'limit' => ['schema' => ['type' => 'integer', 'maximum' => 100, 'default' => 50]],
            ],
            'data' => $this->wrap('tasks', ['type' => 'array', 'items' => $task]),
        ]);
        $this->add('/tasks/{id}', 'get', 'Tasks', 'Get a task', [
            'desc' => 'Task with its comments, activity history, CRM interactions (CRM projects) and custom property values.', 'path' => $id,
            'data' => $this->obj(['task' => $task, 'comments' => ['type' => 'array', 'items' => $this->ref('Comment')], 'activity' => ['type' => 'array', 'items' => ['type' => 'object']], 'interactions' => ['type' => 'array', 'items' => $this->ref('Interaction')], 'properties' => ['type' => 'array', 'items' => $this->ref('Property')], 'values' => ['type' => 'object', 'additionalProperties' => true]]),
        ]);
        $this->add('/tasks/{id}', 'patch', 'Tasks', 'Update a task', [
            'desc' => 'Send only the fields to change. Setting `column_id` changes the column without ordering — use **Move** to control position and WIP rules.', 'path' => $id,
            'body' => $this->obj($taskFields + ['column_id' => $this->int()]), 'data' => $this->wrap('task', $task),
        ]);
        $this->add('/tasks/{id}', 'delete', 'Tasks', 'Delete a task', ['path' => $id, 'data' => $this->obj(['deleted' => ['type' => 'boolean']])]);
        $this->add('/tasks/{id}/move', 'post', 'Tasks', 'Move a task (change status / priority)', [
            'desc' => "Moves a task to a column and position. Dragging up or down inside a column changes priority. A column at its **hard** WIP limit returns 422. Fires `task.moved`.\n\nPosition: pass `before_task_id` or `after_task_id` to place it relative to another task; omit both to append.",
            'path' => $id,
            'body' => $this->obj(['column_id' => $this->int(), 'before_task_id' => ['type' => 'integer', 'nullable' => true], 'after_task_id' => ['type' => 'integer', 'nullable' => true]], ['column_id']),
            'data' => $this->obj(['task' => $task, 'columns' => ['type' => 'array', 'items' => ['type' => 'object']]]),
        ]);

        // Comments
        $this->add('/tasks/{id}/comments', 'post', 'Comments', 'Comment on a task', [
            'path' => $id, 'body' => $this->obj(['body' => $this->str()], ['body']), 'data' => $this->wrap('comment', $this->ref('Comment')),
        ]);

        // Properties
        $prop = $this->ref('Property');
        $this->add('/projects/{id}/properties', 'get', 'Properties', 'List custom properties', ['path' => $id, 'data' => $this->wrap('properties', ['type' => 'array', 'items' => $prop])]);
        $this->add('/projects/{id}/properties', 'post', 'Properties', 'Create a custom property', [
            'path' => $id, 'body' => $this->obj(['name' => $this->str(), 'type' => $this->str('', ['text', 'number', 'boolean', 'date', 'select', 'multi_select', 'status', 'assignee'])], ['name', 'type']),
            'data' => $this->wrap('property', $prop),
        ]);
        $this->add('/projects/{id}/properties/reorder', 'post', 'Properties', 'Reorder properties', ['path' => $id, 'body' => $this->obj(['ordered_ids' => ['type' => 'array', 'items' => ['type' => 'integer']]], ['ordered_ids']), 'data' => $this->obj(['properties' => ['type' => 'array', 'items' => $prop]])]);
        $this->add('/properties/{id}', 'patch', 'Properties', 'Rename a property', ['path' => $id, 'body' => $this->obj(['name' => $this->str()]), 'data' => $this->wrap('property', $prop)]);
        $this->add('/properties/{id}', 'delete', 'Properties', 'Delete a property', ['path' => $id, 'data' => $this->obj(['deleted' => ['type' => 'boolean']])]);
        $opt = $this->obj(['label' => $this->str(), 'color' => $this->str(), 'category' => $this->str('', ['todo', 'in_progress', 'done'])]);
        $this->add('/properties/{id}/options', 'post', 'Properties', 'Add a select option', ['path' => $id, 'body' => $opt + ['required' => ['label']], 'data' => ['type' => 'object']]);
        $this->add('/properties/{id}/options/reorder', 'post', 'Properties', 'Reorder options', ['path' => $id, 'body' => $this->obj(['ordered_ids' => ['type' => 'array', 'items' => ['type' => 'integer']]], ['ordered_ids']), 'data' => ['type' => 'object']]);
        $this->add('/property-options/{id}', 'patch', 'Properties', 'Update an option', ['path' => $id, 'body' => $opt, 'data' => ['type' => 'object']]);
        $this->add('/property-options/{id}', 'delete', 'Properties', 'Delete an option', ['path' => $id, 'data' => ['type' => 'object']]);
        $this->add('/tasks/{id}/properties/{propertyId}', 'patch', 'Properties', 'Set a task\'s property value', [
            'desc' => 'The value shape depends on the property type: string, number, boolean, `YYYY-MM-DD`, an option ID, an array of option IDs, or a user ID.',
            'path' => $id + ['propertyId' => 'Property ID'], 'body' => $this->obj(['value' => ['nullable' => true, 'description' => 'Any JSON value matching the property type']], ['value']),
            'data' => $this->obj(['property_id' => $this->int(), 'value' => ['nullable' => true]]),
        ]);

        // CRM
        $crm = ['scope' => 'crm'];
        $this->add('/projects/{id}/contacts', 'get', 'CRM', 'List contacts', $crm + ['path' => $id, 'query' => ['q' => ['schema' => ['type' => 'string'], 'description' => 'Search name, company or email']], 'data' => $this->wrap('contacts', ['type' => 'array', 'items' => $this->ref('Contact')])]);
        $this->add('/projects/{id}/contacts', 'post', 'CRM', 'Create a contact', $crm + [
            'path' => $id, 'status' => 201,
            'body' => $this->obj(['name' => $this->str(), 'company' => $this->str(), 'email' => $this->str('', null, 'email'), 'phone' => $this->str(), 'notes' => $this->str()], ['name']),
            'data' => $this->wrap('contact', $this->ref('Contact')),
        ]);
        $this->add('/tasks/{id}/interactions', 'get', 'CRM', 'List a deal\'s interactions', $crm + ['path' => $id, 'data' => $this->wrap('interactions', ['type' => 'array', 'items' => $this->ref('Interaction')])]);
        $interactionBody = $this->obj([
            'type' => $this->str('', ['call', 'email', 'meeting', 'note', 'other']), 'subject' => $this->str(), 'body' => $this->str(),
            'outcome' => $this->str('', ['positive', 'neutral', 'negative']), 'duration_min' => $this->int(),
            'occurred_at' => $this->str('', null, 'date-time'), 'next_action' => $this->str(), 'next_action_at' => $this->str('', null, 'date-time'),
        ]);
        $this->add('/tasks/{id}/interactions', 'post', 'CRM', 'Log an interaction', $crm + ['path' => $id, 'status' => 201, 'body' => $interactionBody, 'data' => $this->wrap('interaction', $this->ref('Interaction'))]);
        $this->add('/interactions/{id}', 'patch', 'CRM', 'Edit an interaction', $crm + ['path' => $id, 'body' => $interactionBody, 'data' => $this->wrap('interaction', $this->ref('Interaction'))]);
        $this->add('/interactions/{id}', 'delete', 'CRM', 'Delete an interaction', $crm + ['path' => $id, 'data' => $this->obj(['deleted' => ['type' => 'boolean']])]);
        $this->add('/projects/{id}/crm/metrics', 'get', 'CRM', 'Pipeline metrics', $crm + ['desc' => 'Open value, weighted forecast, win rate, stale deals, overdue follow-ups.', 'path' => $id, 'data' => ['type' => 'object']]);

        // Webhooks
        $wh = $this->ref('Webhook');
        $adm = ['scope' => 'admin'];
        $events = implode(', ', array_map(static fn ($e) => "`{$e}`", EventCatalog::names()));
        $this->add('/webhook-events', 'get', 'Webhooks', 'List event types', $adm + ['desc' => "Available events: {$events}.", 'data' => $this->obj(['groups' => ['type' => 'object', 'additionalProperties' => true]])]);
        $this->add('/webhooks', 'get', 'Webhooks', 'List webhooks', $adm + [
            'desc' => 'Without `project_id`: global webhooks (admin users only, unrestricted tokens only). With it: that project\'s webhooks (owner/admin).',
            'query' => ['project_id' => ['schema' => ['type' => 'integer']]], 'data' => $this->wrap('webhooks', ['type' => 'array', 'items' => $wh]),
        ]);
        $hookBody = $this->obj([
            'name' => $this->str(), 'url' => $this->str('Public http(s) URL', null, 'uri'),
            'events' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Event names, or `["*"]` for all'],
            'filters' => $this->obj(['from_column_id' => $this->int(), 'to_column_id' => $this->int()]) + ['description' => 'Only for `task.moved`'],
            'is_active' => ['type' => 'boolean'],
        ]);
        $this->add('/webhooks', 'post', 'Webhooks', 'Create a webhook', $adm + [
            'status' => 201, 'desc' => 'Pass `project_id` for a project (or CRM pipeline) webhook; omit it for a global one. The response includes the signing `secret`.',
            'body' => $hookBody + ['required' => ['name', 'url', 'events']] + [],
            'data' => $this->wrap('webhook', $wh),
        ]);
        $this->paths['/webhooks']['post']['requestBody']['content']['application/json']['schema']['properties']['project_id'] = ['type' => 'integer', 'nullable' => true];
        $this->add('/webhooks/{id}', 'patch', 'Webhooks', 'Update a webhook', $adm + ['path' => $id, 'body' => $hookBody, 'data' => $this->wrap('webhook', $wh)]);
        $this->add('/webhooks/{id}', 'delete', 'Webhooks', 'Delete a webhook', $adm + ['path' => $id, 'data' => $this->obj(['deleted' => ['type' => 'boolean']])]);
        $this->add('/webhooks/{id}/test', 'post', 'Webhooks', 'Send a test delivery', $adm + ['path' => $id, 'data' => $this->obj(['ok' => ['type' => 'boolean'], 'status' => $this->int()])]);
        $this->add('/webhooks/{id}/rotate-secret', 'post', 'Webhooks', 'Rotate the signing secret', $adm + ['path' => $id, 'data' => $this->wrap('webhook', $wh)]);
        $this->add('/webhooks/{id}/deliveries', 'get', 'Webhooks', 'Recent deliveries', $adm + ['path' => $id, 'data' => $this->wrap('deliveries', ['type' => 'array', 'items' => ['type' => 'object']])]);
        $this->add('/webhook-deliveries/{id}/redeliver', 'post', 'Webhooks', 'Redeliver', $adm + ['path' => $id, 'data' => $this->obj(['redelivered' => ['type' => 'boolean']])]);

        // MCP
        $this->paths['/mcp'] = ['post' => [
            'tags' => ['MCP'], 'summary' => 'MCP endpoint (Streamable HTTP)', 'operationId' => 'mcp',
            'description' => "Model Context Protocol over HTTP, for AI agents (Claude, Cursor, …). Stateless: every POST is one JSON-RPC 2.0 message and gets one JSON response (no SSE, no session id).\n\n"
                . "Supported: `initialize`, `ping`, `tools/list`, `tools/call`, `resources/list`, `resources/read`, `prompts/list`, `prompts/get`.\n\n"
                . "Tools are listed per token — you only see tools your scopes allow, and every call is checked against the token's project restriction. Send `MCP-Protocol-Version: 2025-06-18`.\n\n"
                . "Claude Code: `claude mcp add --transport http joseph <server>/mcp --header \"Authorization: Bearer <token>\"`.\n\n"
                . "Also served at `/mcp` (no `/api/v1` prefix).",
            'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['type' => 'object'], 'example' => ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']]]],
            'responses' => ['200' => ['description' => 'JSON-RPC response', 'content' => ['application/json' => ['schema' => ['type' => 'object']]]], '202' => ['description' => 'Notification accepted'], '401' => ['description' => 'Bad token']],
        ]];
    }

    private function schemas(): array
    {
        $dt = ['type' => 'string', 'format' => 'date-time'];
        return [
            'Error' => $this->obj(['ok' => ['type' => 'boolean', 'example' => false], 'error' => ['type' => 'string'], 'fields' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']]]),
            'User' => $this->obj(['id' => $this->int(), 'name' => $this->str(), 'email' => $this->str(), 'role' => $this->str('', ['admin', 'collaborator', 'viewer'])]),
            'Project' => $this->obj([
                'id' => $this->int(), 'name' => $this->str(), 'description' => ['type' => 'string', 'nullable' => true], 'type' => $this->str('', ['task', 'crm']),
                'color' => $this->str(), 'currency' => ['type' => 'string', 'nullable' => true], 'is_archived' => ['type' => 'boolean'], 'owner_id' => $this->int(), 'created_at' => $dt,
                'columns' => ['type' => 'array', 'items' => $this->ref('Column'), 'description' => 'Only on GET /projects/{id}'],
            ]),
            'Column' => $this->obj([
                'id' => $this->int(), 'project_id' => $this->int(), 'name' => $this->str(), 'color' => $this->str(), 'position' => $this->int(),
                'wip_limit' => ['type' => 'integer', 'nullable' => true], 'wip_mode' => $this->str('', ['soft', 'hard']), 'is_done' => ['type' => 'boolean'],
                'crm_stage' => $this->str('', ['open', 'won', 'lost']), 'task_count' => $this->int(),
            ]),
            'Task' => $this->obj([
                'id' => $this->int(), 'project_id' => $this->int(), 'column_id' => $this->int(), 'title' => $this->str(), 'description' => ['type' => 'string', 'nullable' => true],
                'position' => $this->int(), 'priority' => $this->str('', ['low', 'normal', 'high', 'urgent']), 'assignee_id' => ['type' => 'integer', 'nullable' => true],
                'creator_id' => $this->int(), 'due_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true], 'completed_at' => ['type' => 'string', 'nullable' => true],
                'crm_contact_id' => ['type' => 'integer', 'nullable' => true], 'deal_value' => ['type' => 'string', 'nullable' => true], 'probability' => ['type' => 'integer', 'nullable' => true],
                'expected_close' => ['type' => 'string', 'nullable' => true], 'created_at' => $dt,
            ]),
            'Comment' => $this->obj(['id' => $this->int(), 'task_id' => $this->int(), 'user_id' => $this->int(), 'body' => $this->str(), 'created_at' => $dt]),
            'Label' => $this->obj(['id' => $this->int(), 'name' => $this->str(), 'color' => $this->str()]),
            'Member' => $this->obj(['id' => $this->int(), 'name' => $this->str(), 'email' => $this->str(), 'global_role' => $this->str(), 'project_role' => ['type' => 'string', 'nullable' => true]]),
            'Property' => $this->obj(['id' => $this->int(), 'project_id' => $this->int(), 'name' => $this->str(), 'type' => $this->str(), 'position' => $this->int(), 'options' => ['type' => 'array', 'items' => ['type' => 'object']]]),
            'Contact' => $this->obj(['id' => $this->int(), 'project_id' => $this->int(), 'name' => $this->str(), 'company' => ['type' => 'string', 'nullable' => true], 'email' => ['type' => 'string', 'nullable' => true], 'phone' => ['type' => 'string', 'nullable' => true], 'notes' => ['type' => 'string', 'nullable' => true]]),
            'Interaction' => $this->obj(['id' => $this->int(), 'task_id' => $this->int(), 'user_id' => $this->int(), 'type' => $this->str('', ['call', 'email', 'meeting', 'note', 'other']), 'subject' => ['type' => 'string', 'nullable' => true], 'body' => ['type' => 'string', 'nullable' => true], 'outcome' => ['type' => 'string', 'nullable' => true], 'occurred_at' => $dt, 'next_action' => ['type' => 'string', 'nullable' => true], 'next_action_at' => ['type' => 'string', 'nullable' => true]]),
            'Webhook' => $this->obj([
                'id' => $this->int(), 'project_id' => ['type' => 'integer', 'nullable' => true, 'description' => 'null = global'], 'name' => $this->str(), 'url' => $this->str(),
                'secret' => $this->str('HMAC signing secret'), 'events' => ['type' => 'array', 'items' => ['type' => 'string']], 'filters' => ['type' => 'object'],
                'is_active' => ['type' => 'boolean'], 'created_at' => $dt, 'last_delivery' => ['type' => 'object', 'nullable' => true],
            ]),
        ];
    }
}
