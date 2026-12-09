<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\HttpException;
use Joseph\Core\Response;

/**
 * Personal access token management for the MCP server (§17.5). Admins may
 * create tokens for any user; ordinary users only for themselves, and only
 * when mcp.allow_user_tokens is on.
 */
final class McpTokenController extends Controller
{
    public function mine(array $params): Response
    {
        return (new ProfileController($this->app, $this->request))->agents($params);
    }

    public function store(array $params): Response
    {
        $actor = $this->app->auth->user();
        $targetUserId = (int) $this->request->input('user_id', $actor['id']);

        $isAdmin = $this->app->gate->isAdmin();
        $allowUserTokens = (bool) $this->app->settings->get('mcp.allow_user_tokens', false);
        $mcpEnabled = (bool) $this->app->settings->get('mcp.enabled', false);

        if (!$mcpEnabled) {
            return $this->jsonError(t('tokens.api_disabled'), 403);
        }

        if (!$isAdmin) {
            if (!$allowUserTokens || $targetUserId !== (int) $actor['id']) {
                return $this->jsonError(t('tokens.not_allowed'), 403);
            }
        }

        $name = trim((string) $this->request->input('name', ''));
        if ($name === '') {
            return $this->jsonError(t('tokens.name_required'), 422);
        }

        $scopes = $this->request->input('scopes');
        $scopes = is_array($scopes) ? $scopes : explode(',', (string) $this->app->settings->get('mcp.default_scopes', 'read,write'));

        // project_ids: absent/null = every project this user can access.
        $projectIds = $this->request->input('project_ids');
        $projectIds = is_array($projectIds) ? $projectIds : null;

        $maxDays = (int) $this->app->settings->get('mcp.max_token_days', 365);
        $expiresInDays = (int) $this->request->input('expires_in_days', $maxDays ?: 365);
        if ($maxDays > 0) {
            $expiresInDays = $expiresInDays > 0 ? min($expiresInDays, $maxDays) : $maxDays; // "never" is capped
        }

        $target = $targetUserId === (int) $actor['id']
            ? $actor
            : $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('users') . ' WHERE id = :id AND is_active = 1', ['id' => $targetUserId]);
        if ($target === null) {
            return $this->jsonError(t('users.unknown_or_inactive'), 422);
        }

        $tokens = new \Joseph\Services\ApiTokenService($this->app->db, $this->app->projects);
        $created = $tokens->create($target, (int) $actor['id'], $name, $scopes, $projectIds, $expiresInDays);

        return $this->json([
            'token' => $created['token'],
            'id' => $created['id'],
            'warning' => 'This token is shown once. Store it now — it cannot be recovered.',
            'tokens' => $tokens->list($this->app->gate->isAdmin() ? null : (int) $actor['id']),
        ]);
    }

    public function revoke(array $params): Response
    {
        $id = (int) $params['id'];
        $token = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('mcp_tokens') . ' WHERE id = :id', ['id' => $id]);
        if ($token === null) {
            throw new HttpException(404, t('tokens.not_found'));
        }

        $isOwner = (int) $token['user_id'] === $this->userId();
        if (!$isOwner && !$this->app->gate->isAdmin()) {
            throw new HttpException(403, t('tokens.forbidden'));
        }

        $this->app->db->update('mcp_tokens', ['revoked_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);
        return $this->json(['revoked' => true]);
    }

    public function usage(array $params): Response
    {
        $isAdmin = $this->app->gate->isAdmin();
        $userId = $isAdmin ? $this->request->get('user_id') : $this->userId();

        $where = ['1=1'];
        $queryParams = [];
        if ($userId !== null) {
            $where[] = 'r.user_id = :uid';
            $queryParams['uid'] = $userId;
        }
        if ($isAdmin && $this->request->get('tool')) {
            $where[] = 'r.tool_name = :tool';
            $queryParams['tool'] = $this->request->get('tool');
        }

        $byTool = $this->app->db->fetchAll(
            'SELECT tool_name, COUNT(*) AS calls FROM ' . $this->app->db->table('mcp_requests')
            . ' r WHERE ' . implode(' AND ', $where) . ' AND tool_name IS NOT NULL GROUP BY tool_name ORDER BY calls DESC',
            $queryParams
        );

        $perDay = $this->app->db->fetchAll(
            'SELECT DATE(created_at) AS day, COUNT(*) AS calls FROM ' . $this->app->db->table('mcp_requests')
            . ' r WHERE ' . implode(' AND ', $where) . ' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY day ASC',
            $queryParams
        );

        $totals = $this->app->db->fetchOne(
            'SELECT COUNT(*) AS total, SUM(outcome = "ok") AS ok, SUM(outcome != "ok") AS errors '
            . 'FROM ' . $this->app->db->table('mcp_requests') . ' r WHERE ' . implode(' AND ', $where),
            $queryParams
        );

        return $this->json(['by_tool' => $byTool, 'per_day' => $perDay, 'totals' => $totals]);
    }
}
