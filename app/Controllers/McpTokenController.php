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
            return $this->jsonError('MCP is not enabled. Ask an admin to enable it in Settings → Agents.', 403);
        }

        if (!$isAdmin) {
            if (!$allowUserTokens || $targetUserId !== (int) $actor['id']) {
                return $this->jsonError('You are not allowed to create agent tokens.', 403);
            }
        }

        $name = trim((string) $this->request->input('name', ''));
        if ($name === '') {
            return $this->jsonError('Give the token a name, e.g. "Claude Code laptop".', 422);
        }

        $scopes = (array) $this->request->input('scopes', explode(',', (string) $this->app->settings->get('mcp.default_scopes', 'read,write')));
        $scopes = implode(',', array_intersect($scopes, ['read', 'write', 'crm']));

        $projectIds = $this->request->input('project_ids', null);
        $maxDays = (int) $this->app->settings->get('mcp.max_token_days', 365);
        $expiresInDays = (int) $this->request->input('expires_in_days', $maxDays ?: 365);
        if ($maxDays > 0) {
            $expiresInDays = min($expiresInDays, $maxDays);
        }

        $rawToken = 'jp_mcp_' . bin2hex(random_bytes(24));
        $id = $this->app->db->insert('mcp_tokens', [
            'user_id' => $targetUserId,
            'created_by' => $actor['id'],
            'name' => $name,
            'kind' => 'pat',
            'token_hash' => hash('sha256', $rawToken),
            'token_prefix' => substr($rawToken, 0, 12),
            'scopes' => $scopes !== '' ? $scopes : 'read',
            'project_ids' => $projectIds !== null ? json_encode((array) $projectIds) : null,
            'expires_at' => $expiresInDays > 0 ? date('Y-m-d H:i:s', time() + $expiresInDays * 86400) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->json([
            'token' => $rawToken,
            'id' => $id,
            'warning' => 'This token is shown once. Store it now — it cannot be recovered.',
        ]);
    }

    public function revoke(array $params): Response
    {
        $id = (int) $params['id'];
        $token = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('mcp_tokens') . ' WHERE id = :id', ['id' => $id]);
        if ($token === null) {
            throw new HttpException(404, 'Token not found');
        }

        $isOwner = (int) $token['user_id'] === $this->userId();
        if (!$isOwner && !$this->app->gate->isAdmin()) {
            throw new HttpException(403, 'Forbidden');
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
