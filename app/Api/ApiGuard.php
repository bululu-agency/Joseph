<?php

declare(strict_types=1);

namespace Joseph\Api;

use Joseph\App;
use Joseph\Core\Config;
use Joseph\Core\HttpException;
use Joseph\Core\Request;
use Joseph\Mcp\McpAuth;
use Joseph\Mcp\McpContext;
use Joseph\Mcp\RateLimiter;

/**
 * Authenticates a bearer-token request to /api/v1/* and enforces, in order:
 * API enabled -> HTTPS -> valid token -> rate limit -> scope -> project
 * restriction. On success the token's user becomes the app's current user,
 * so Gate, events and attribution behave exactly as they do in the browser.
 *
 * Token scopes:
 *   read   - GET endpoints
 *   write  - everything that changes tasks, columns, comments, projects...
 *   crm    - CRM endpoints (contacts, interactions, pipeline metrics)
 *   admin  - webhook management
 */
final class ApiGuard
{
    public function __construct(private App $app)
    {
    }

    /**
     * @param array $route  the matched route (path pattern + opts)
     * @param array $params URL parameters
     */
    public function authenticate(Request $request, array $route, array $params): McpContext
    {
        if (!(bool) $this->app->settings->get('mcp.enabled', false)) {
            throw new HttpException(403, 'API access is disabled. An admin can enable it in Settings → API & Agents.');
        }
        if (!$request->isSecure() && !$request->isLoopbackHost() && !(bool) Config::get('app.debug', false)) {
            throw new HttpException(403, 'The API requires HTTPS');
        }

        $ctx = (new McpAuth($this->app->db))->resolve($request);

        $limiter = new RateLimiter($this->app->storageDir . '/cache');
        $wait = $limiter->hit((int) $ctx->tokenId, (int) $this->app->settings->get('mcp.rate_limit_per_minute', 120));
        if ($wait !== null) {
            throw new HttpException(429, "Rate limit exceeded. Retry in {$wait}s.");
        }

        $opts = $route['opts'];
        $scope = $opts['scope'] ?? ($request->method() === 'GET' ? 'read' : 'write');
        if (!$ctx->hasScope($scope)) {
            throw new HttpException(403, "This token does not have the '{$scope}' scope.");
        }

        $projectId = $this->resolveProjectId($route['path'], $params, $request);
        if ($projectId !== null) {
            if (!$ctx->canAccessProject($projectId)) {
                throw new HttpException(403, 'This token is not authorized for that project.');
            }
        } elseif ($ctx->allowedProjectIds !== null && empty($opts['filtered'])) {
            throw new HttpException(403, 'This token is restricted to specific projects and cannot use this endpoint.');
        }

        $this->app->auth->setUser($ctx->user);
        $this->app->apiContext = $ctx;
        return $ctx;
    }

    /**
     * Maps a route to the project it touches, so a token restricted to
     * projects [3, 5] can never reach a task, column, property, contact
     * interaction or webhook that lives anywhere else.
     */
    private function resolveProjectId(string $path, array $params, Request $request): ?int
    {
        $segments = explode('/', trim($path, '/'));
        $resource = $segments[1] ?? '';
        $id = isset($params['id']) ? (int) $params['id'] : null;
        $db = $this->app->db;

        return match ($resource) {
            'projects' => $id,
            'tasks' => $id !== null ? $this->scalar('SELECT project_id FROM ' . $db->table('tasks') . ' WHERE id = :id', $id) : null,
            'columns' => $id !== null ? $this->scalar('SELECT project_id FROM ' . $db->table('columns') . ' WHERE id = :id', $id) : null,
            'properties' => $id !== null ? $this->scalar('SELECT project_id FROM ' . $db->table('properties') . ' WHERE id = :id', $id) : null,
            'property-options' => $id !== null ? $this->scalar(
                'SELECT p.project_id FROM ' . $db->table('property_options') . ' o JOIN ' . $db->table('properties') . ' p ON p.id = o.property_id WHERE o.id = :id',
                $id
            ) : null,
            'contacts' => $id !== null ? $this->scalar('SELECT project_id FROM ' . $db->table('crm_contacts') . ' WHERE id = :id', $id) : null,
            'interactions' => $id !== null ? $this->scalar(
                'SELECT t.project_id FROM ' . $db->table('crm_interactions') . ' i JOIN ' . $db->table('tasks') . ' t ON t.id = i.task_id WHERE i.id = :id',
                $id
            ) : null,
            'webhooks' => $id !== null
                ? $this->scalar('SELECT project_id FROM ' . $db->table('webhooks') . ' WHERE id = :id', $id)
                : ($request->input('project_id') !== null && $request->input('project_id') !== '' ? (int) $request->input('project_id') : null),
            'webhook-deliveries' => $id !== null ? $this->scalar(
                'SELECT w.project_id FROM ' . $db->table('webhook_deliveries') . ' d JOIN ' . $db->table('webhooks') . ' w ON w.id = d.webhook_id WHERE d.id = :id',
                $id
            ) : null,
            default => null,
        };
    }

    private function scalar(string $sql, int $id): ?int
    {
        $value = $this->app->db->fetchColumn($sql, ['id' => $id]);
        return $value !== false && $value !== null ? (int) $value : null;
    }
}
