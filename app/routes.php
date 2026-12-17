<?php

declare(strict_types=1);

/**
 * All routes, registered on the Router built in App::__construct().
 * See blueprint Appendix A for the full table this mirrors.
 *
 * @var \Joseph\Core\Router $router
 */

use Joseph\Auth\Role;
use Joseph\Controllers\AgentAdminController;
use Joseph\Controllers\AgentController;
use Joseph\Controllers\AgentCronController;
use Joseph\Controllers\AuthController;
use Joseph\Controllers\BoardController;
use Joseph\Controllers\ColumnController;
use Joseph\Controllers\CrmController;
use Joseph\Controllers\DashboardController;
use Joseph\Controllers\McpTokenController;
use Joseph\Controllers\NotificationController;
use Joseph\Controllers\ProfileController;
use Joseph\Controllers\ProjectController;
use Joseph\Controllers\PropertyController;
use Joseph\Controllers\SettingsController;
use Joseph\Controllers\ProjectApiController;
use Joseph\Controllers\TaskController;
use Joseph\Controllers\UserController;
use Joseph\Controllers\WebhookController;
use Joseph\Api\DocsController;
use Joseph\Mcp\McpController;

/** @var \Joseph\Core\Router $router */

// ---- Guest routes ----
$router->group(['guest' => true], function ($r) {
    $r->get('/login', [AuthController::class, 'showLogin']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->get('/forgot-password', [AuthController::class, 'showForgot']);
    $r->post('/forgot-password', [AuthController::class, 'sendReset']);
    $r->get('/reset-password/{token}', [AuthController::class, 'showReset']);
    $r->post('/reset-password', [AuthController::class, 'reset']);
});

$router->get('/api/agent/projects/{id}/state', [AgentController::class, 'state'], ['api' => false]);
$router->post('/api/agent/projects/{id}/sessions', [AgentController::class, 'createSession'], ['api' => false]);
$router->post('/api/agent/sessions/{id}/archive', [AgentController::class, 'archive'], ['api' => false]);
$router->post('/api/agent/sessions/{id}/messages', [AgentController::class, 'postMessage'], ['api' => false]);
$router->get('/api/agent/sessions/{id}/events', [AgentController::class, 'events'], ['api' => false]);
$router->post('/api/agent/runs/{id}/cancel', [AgentController::class, 'cancel'], ['api' => false]);
$router->post('/api/agent/runs/{id}/retry', [AgentController::class, 'retry'], ['api' => false]);
$router->post('/api/agent/tool-calls/{id}/decision', [AgentController::class, 'decision'], ['api' => false]);

$adminAgent = ['role' => Role::ADMIN, 'api' => false];
$router->get('/admin/settings/agent', [AgentAdminController::class, 'page'], $adminAgent);
$router->get('/api/admin/agent/bootstrap', [AgentAdminController::class, 'bootstrap'], $adminAgent);
$router->patch('/api/admin/agent/settings', [AgentAdminController::class, 'saveSettings'], $adminAgent);
$router->post('/api/admin/agent/cron-key', [AgentAdminController::class, 'regenerateCronKey'], $adminAgent);
$router->post('/api/admin/agent/connections', [AgentAdminController::class, 'saveConnection'], $adminAgent);
$router->patch('/api/admin/agent/connections/{id}', [AgentAdminController::class, 'saveConnection'], $adminAgent);
$router->delete('/api/admin/agent/connections/{id}', [AgentAdminController::class, 'deleteConnection'], $adminAgent);
$router->post('/api/admin/agent/connections/{id}/test', [AgentAdminController::class, 'testConnection'], $adminAgent);
$router->get('/api/admin/agent/connections/{id}/models', [AgentAdminController::class, 'connectionModels'], $adminAgent);
$router->post('/api/admin/agent/skills', [AgentAdminController::class, 'saveSkill'], $adminAgent);
$router->patch('/api/admin/agent/skills/{id}', [AgentAdminController::class, 'saveSkill'], $adminAgent);
$router->delete('/api/admin/agent/skills/{id}', [AgentAdminController::class, 'deleteSkill'], $adminAgent);
$router->post('/api/admin/agent/mcp-servers', [AgentAdminController::class, 'saveMcpServer'], $adminAgent);
$router->patch('/api/admin/agent/mcp-servers/{id}', [AgentAdminController::class, 'saveMcpServer'], $adminAgent);
$router->delete('/api/admin/agent/mcp-servers/{id}', [AgentAdminController::class, 'deleteMcpServer'], $adminAgent);
$router->post('/api/admin/agent/mcp-servers/{id}/refresh', [AgentAdminController::class, 'refreshMcpServer'], $adminAgent);
$router->get('/api/admin/agent/usage', [AgentAdminController::class, 'usage'], $adminAgent);
$router->get('/api/admin/agent/health', [AgentAdminController::class, 'health'], $adminAgent);
$router->get('/projects/{id}/agent', [AgentAdminController::class, 'projectPage']);
$router->get('/api/projects/{id}/agent-config', [AgentAdminController::class, 'projectConfig'], ['api' => false]);
$router->patch('/api/projects/{id}/agent-config', [AgentAdminController::class, 'saveProjectConfig'], ['api' => false]);
$router->delete('/api/projects/{id}/agent-config', [AgentAdminController::class, 'resetProjectConfig'], ['api' => false]);

$router->get('/agent/cron', [AgentCronController::class, 'run'], ['guest' => true, 'csrf' => false, 'api' => false]);

$router->post('/logout', [AuthController::class, 'logout']);

// ---- Authenticated pages ----
$router->get('/', [DashboardController::class, 'index']);
$router->get('/more', [DashboardController::class, 'more']);
$router->get('/profile', [ProfileController::class, 'edit']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->get('/profile/agents', [McpTokenController::class, 'mine']);
$router->get('/notifications', [NotificationController::class, 'index']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
$router->get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount'], ['api' => false]);

$router->get('/projects', [ProjectController::class, 'index']);
$router->get('/projects/create', [ProjectController::class, 'create'], ['role' => Role::COLLABORATOR]);
$router->post('/projects', [ProjectController::class, 'store'], ['role' => Role::COLLABORATOR]);
$router->get('/projects/{id}', [BoardController::class, 'show']);
$router->get('/projects/{id}/edit', [ProjectController::class, 'edit']);
$router->post('/projects/{id}', [ProjectController::class, 'update']);
$router->post('/projects/{id}/archive', [ProjectController::class, 'archive']);
$router->post('/projects/{id}/delete', [ProjectController::class, 'destroy']);
$router->get('/projects/{id}/members', [ProjectController::class, 'members']);
$router->post('/projects/{id}/members', [ProjectController::class, 'addMember']);
$router->post('/projects/{id}/members/{userId}/remove', [ProjectController::class, 'removeMember']);
$router->get('/projects/{id}/webhooks', [WebhookController::class, 'projectPage']);

// ---- JSON API ----
// Everything under /api/ is also served at /api/v1/ with bearer-token auth
// (see Router::dispatch + Api\ApiGuard). Route options used there:
//   scope    => override the default read (GET) / write (other) scope
//   filtered => token-restricted callers allowed; the controller filters
//   api      => false: never reachable with a token; 'self': authenticates itself
$router->get('/api/me', [ProjectApiController::class, 'me'], ['filtered' => true]);
$router->get('/api/projects', [ProjectApiController::class, 'index'], ['filtered' => true]);
$router->post('/api/projects', [ProjectApiController::class, 'store']);
$router->get('/api/projects/{id}', [ProjectApiController::class, 'show']);
$router->patch('/api/projects/{id}', [ProjectApiController::class, 'update']);
$router->delete('/api/projects/{id}', [ProjectApiController::class, 'destroy']);
$router->post('/api/projects/{id}/archive', [ProjectApiController::class, 'archive']);
$router->get('/api/projects/{id}/members', [ProjectApiController::class, 'members']);
$router->post('/api/projects/{id}/members', [ProjectApiController::class, 'addMember']);
$router->delete('/api/projects/{id}/members/{userId}', [ProjectApiController::class, 'removeMember']);
$router->get('/api/projects/{id}/labels', [ProjectApiController::class, 'labels']);
$router->get('/api/projects/{id}/board', [BoardController::class, 'data']);
$router->post('/api/projects/{id}/columns', [ColumnController::class, 'store']);
$router->patch('/api/columns/{id}', [ColumnController::class, 'update']);
$router->delete('/api/columns/{id}', [ColumnController::class, 'destroy']);
$router->post('/api/projects/{id}/columns/reorder', [ColumnController::class, 'reorder']);

$router->post('/api/projects/{id}/tasks', [TaskController::class, 'store']);
$router->get('/api/tasks/search', [TaskController::class, 'search'], ['filtered' => true]);
$router->get('/api/tasks/{id}', [TaskController::class, 'show']);
$router->patch('/api/tasks/{id}', [TaskController::class, 'update']);
$router->delete('/api/tasks/{id}', [TaskController::class, 'destroy']);
$router->post('/api/tasks/{id}/move', [TaskController::class, 'move']);
$router->post('/api/tasks/{id}/comments', [TaskController::class, 'comment']);
$router->post('/api/projects/{id}/labels', [TaskController::class, 'storeLabel']);

$router->get('/api/projects/{id}/properties', [PropertyController::class, 'index']);
$router->post('/api/projects/{id}/properties', [PropertyController::class, 'store']);
$router->post('/api/projects/{id}/properties/reorder', [PropertyController::class, 'reorder']);
$router->patch('/api/properties/{id}', [PropertyController::class, 'update']);
$router->delete('/api/properties/{id}', [PropertyController::class, 'destroy']);
$router->post('/api/properties/{id}/options', [PropertyController::class, 'storeOption']);
$router->post('/api/properties/{id}/options/reorder', [PropertyController::class, 'reorderOptions']);
$router->patch('/api/property-options/{id}', [PropertyController::class, 'updateOption']);
$router->delete('/api/property-options/{id}', [PropertyController::class, 'destroyOption']);
$router->patch('/api/tasks/{id}/properties/{propertyId}', [PropertyController::class, 'setValue']);

$router->get('/api/projects/{id}/contacts', [CrmController::class, 'contacts'], ['scope' => 'crm']);
$router->post('/api/projects/{id}/contacts', [CrmController::class, 'storeContact'], ['scope' => 'crm']);
$router->patch('/api/contacts/{id}', [CrmController::class, 'updateContact'], ['scope' => 'crm']);
$router->get('/api/tasks/{id}/interactions', [CrmController::class, 'interactions'], ['scope' => 'crm']);
$router->post('/api/tasks/{id}/interactions', [CrmController::class, 'storeInteraction'], ['scope' => 'crm']);
$router->patch('/api/interactions/{id}', [CrmController::class, 'updateInteraction'], ['scope' => 'crm']);
$router->delete('/api/interactions/{id}', [CrmController::class, 'deleteInteraction'], ['scope' => 'crm']);
$router->get('/api/projects/{id}/crm/metrics', [CrmController::class, 'metrics'], ['scope' => 'crm']);

// Webhook management (global = admins, project = project owner/admin).
// Token access needs the 'admin' scope.
$router->get('/api/webhook-events', [WebhookController::class, 'events'], ['scope' => 'admin']);
$router->get('/api/webhooks', [WebhookController::class, 'index'], ['scope' => 'admin']);
$router->post('/api/webhooks', [WebhookController::class, 'store'], ['scope' => 'admin']);
$router->patch('/api/webhooks/{id}', [WebhookController::class, 'update'], ['scope' => 'admin']);
$router->delete('/api/webhooks/{id}', [WebhookController::class, 'destroy'], ['scope' => 'admin']);
$router->post('/api/webhooks/{id}/test', [WebhookController::class, 'test'], ['scope' => 'admin']);
$router->post('/api/webhooks/{id}/rotate-secret', [WebhookController::class, 'rotateSecret'], ['scope' => 'admin']);
$router->get('/api/webhooks/{id}/deliveries', [WebhookController::class, 'deliveries'], ['scope' => 'admin']);
$router->post('/api/webhook-deliveries/{id}/redeliver', [WebhookController::class, 'redeliver'], ['scope' => 'admin']);

// Token management is browser-only: a token must never mint tokens.
$router->post('/api/mcp-tokens', [McpTokenController::class, 'store'], ['api' => false]);
$router->post('/api/mcp-tokens/{id}/revoke', [McpTokenController::class, 'revoke'], ['api' => false]);
$router->get('/api/mcp-usage', [McpTokenController::class, 'usage'], ['api' => false]);

// OpenAPI spec + Swagger UI (public: the docs describe the API, not your data).
$router->get('/api/openapi', [DocsController::class, 'spec'], ['guest' => true, 'api' => 'self']);
$router->get('/api/openapi.json', [DocsController::class, 'spec'], ['guest' => true, 'api' => 'self']); // alias (PHP's dev server 404s dotted paths)
$router->get('/api/docs', [DocsController::class, 'ui'], ['guest' => true]);

// ---- Admin ----
$router->group(['prefix' => '/admin', 'role' => Role::ADMIN], function ($r) {
    $r->get('/users', [UserController::class, 'index']);
    $r->get('/users/create', [UserController::class, 'create']);
    $r->post('/users', [UserController::class, 'store']);
    $r->get('/users/{id}/edit', [UserController::class, 'edit']);
    $r->post('/users/{id}', [UserController::class, 'update']);
    $r->post('/users/{id}/toggle', [UserController::class, 'toggleActive']);

    $r->get('/settings', [SettingsController::class, 'general']);
    $r->post('/settings', [SettingsController::class, 'saveGeneral']);
    $r->get('/settings/smtp', [SettingsController::class, 'smtp']);
    $r->post('/settings/smtp', [SettingsController::class, 'saveSmtp']);
    $r->post('/settings/smtp/test', [SettingsController::class, 'testSmtp']);

    $r->get('/settings/webhooks', [WebhookController::class, 'adminPage']);
    $r->post('/settings/webhooks/options', [WebhookController::class, 'saveOptions']);

    $r->get('/settings/mcp', [SettingsController::class, 'mcp']);
    $r->post('/settings/mcp', [SettingsController::class, 'saveMcp']);
    $r->get('/settings/mcp/log', [SettingsController::class, 'mcpLog']);

    $r->get('/system', [SettingsController::class, 'system']);
    $r->post('/system/migrate', [SettingsController::class, 'migrate']);
});

// ---- MCP server (§17): stateless, HTTPS-only, CSRF-exempt, bearer auth ----
$router->post('/mcp', [McpController::class, 'handle'], ['guest' => true, 'csrf' => false]);
$router->get('/mcp', [McpController::class, 'methodNotAllowed'], ['guest' => true, 'csrf' => false]);
// The same endpoint under the versioned API prefix (served at /api/v1/mcp).
$router->post('/api/mcp', [McpController::class, 'handle'], ['guest' => true, 'csrf' => false, 'api' => 'self']);
$router->get('/api/mcp', [McpController::class, 'methodNotAllowed'], ['guest' => true, 'csrf' => false, 'api' => 'self']);
$router->delete('/mcp', [McpController::class, 'methodNotAllowed'], ['guest' => true, 'csrf' => false]);
