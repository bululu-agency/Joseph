<?php

declare(strict_types=1);

/**
 * All routes, registered on the Router built in App::__construct().
 * See blueprint Appendix A for the full table this mirrors.
 *
 * @var \Joseph\Core\Router $router
 */

use Joseph\Auth\Role;
use Joseph\Controllers\AuthController;
use Joseph\Controllers\BoardController;
use Joseph\Controllers\ColumnController;
use Joseph\Controllers\CrmController;
use Joseph\Controllers\DashboardController;
use Joseph\Controllers\McpTokenController;
use Joseph\Controllers\NotificationController;
use Joseph\Controllers\ProfileController;
use Joseph\Controllers\ProjectController;
use Joseph\Controllers\SettingsController;
use Joseph\Controllers\TaskController;
use Joseph\Controllers\UserController;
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

$router->post('/logout', [AuthController::class, 'logout']);

// ---- Authenticated pages ----
$router->get('/', [DashboardController::class, 'index']);
$router->get('/more', [DashboardController::class, 'more']);
$router->get('/profile', [ProfileController::class, 'edit']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->get('/profile/agents', [McpTokenController::class, 'mine']);
$router->get('/notifications', [NotificationController::class, 'index']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
$router->get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount']);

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
$router->get('/projects/{id}/webhooks', [SettingsController::class, 'webhooks']);
$router->post('/projects/{id}/webhooks', [SettingsController::class, 'storeWebhook']);
$router->post('/projects/{id}/webhooks/{wid}', [SettingsController::class, 'updateWebhook']);
$router->post('/projects/{id}/webhooks/{wid}/delete', [SettingsController::class, 'deleteWebhook']);

// ---- JSON API ----
$router->get('/api/projects/{id}/board', [BoardController::class, 'data']);
$router->post('/api/projects/{id}/columns', [ColumnController::class, 'store']);
$router->patch('/api/columns/{id}', [ColumnController::class, 'update']);
$router->delete('/api/columns/{id}', [ColumnController::class, 'destroy']);
$router->post('/api/projects/{id}/columns/reorder', [ColumnController::class, 'reorder']);

$router->post('/api/projects/{id}/tasks', [TaskController::class, 'store']);
$router->get('/api/tasks/search', [TaskController::class, 'search']);
$router->get('/api/tasks/{id}', [TaskController::class, 'show']);
$router->patch('/api/tasks/{id}', [TaskController::class, 'update']);
$router->delete('/api/tasks/{id}', [TaskController::class, 'destroy']);
$router->post('/api/tasks/{id}/move', [TaskController::class, 'move']);
$router->post('/api/tasks/{id}/comments', [TaskController::class, 'comment']);
$router->post('/api/projects/{id}/labels', [TaskController::class, 'storeLabel']);

$router->get('/api/projects/{id}/contacts', [CrmController::class, 'contacts']);
$router->post('/api/projects/{id}/contacts', [CrmController::class, 'storeContact']);
$router->get('/api/tasks/{id}/interactions', [CrmController::class, 'interactions']);
$router->post('/api/tasks/{id}/interactions', [CrmController::class, 'storeInteraction']);
$router->patch('/api/interactions/{id}', [CrmController::class, 'updateInteraction']);
$router->delete('/api/interactions/{id}', [CrmController::class, 'deleteInteraction']);
$router->get('/api/projects/{id}/crm/metrics', [CrmController::class, 'metrics']);

$router->post('/api/mcp-tokens', [McpTokenController::class, 'store']);
$router->post('/api/mcp-tokens/{id}/revoke', [McpTokenController::class, 'revoke']);
$router->get('/api/mcp-usage', [McpTokenController::class, 'usage']);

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

    $r->get('/settings/webhooks', [SettingsController::class, 'webhooks']);
    $r->post('/settings/webhooks', [SettingsController::class, 'storeWebhook']);
    $r->post('/settings/webhooks/{id}', [SettingsController::class, 'updateWebhook']);
    $r->post('/settings/webhooks/{id}/delete', [SettingsController::class, 'deleteWebhook']);
    $r->post('/settings/webhooks/{id}/test', [SettingsController::class, 'testWebhook']);
    $r->get('/settings/webhooks/{id}/deliveries', [SettingsController::class, 'deliveries']);
    $r->post('/deliveries/{id}/redeliver', [SettingsController::class, 'redeliver']);

    $r->get('/settings/mcp', [SettingsController::class, 'mcp']);
    $r->post('/settings/mcp', [SettingsController::class, 'saveMcp']);
    $r->get('/settings/mcp/log', [SettingsController::class, 'mcpLog']);

    $r->get('/system', [SettingsController::class, 'system']);
    $r->post('/system/migrate', [SettingsController::class, 'migrate']);
});

// ---- MCP server (§17): stateless, HTTPS-only, CSRF-exempt, bearer auth ----
$router->post('/mcp', [McpController::class, 'handle'], ['guest' => true, 'csrf' => false]);
$router->get('/mcp', [McpController::class, 'methodNotAllowed'], ['guest' => true, 'csrf' => false]);
$router->delete('/mcp', [McpController::class, 'methodNotAllowed'], ['guest' => true, 'csrf' => false]);
