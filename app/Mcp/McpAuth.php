<?php

declare(strict_types=1);

namespace Joseph\Mcp;

use Joseph\Core\Database;
use Joseph\Core\HttpException;
use Joseph\Core\Request;

/**
 * Resolves a bearer token to a McpContext. Throws 401 on any failure.
 */
final class McpAuth
{
    public function __construct(private Database $db)
    {
    }

    public function resolve(Request $request): McpContext
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            throw new HttpException(401, 'Missing bearer token');
        }

        $row = $this->db->fetchOne(
            'SELECT t.*, u.* , t.id AS token_id FROM ' . $this->db->table('mcp_tokens') . ' t '
            . 'JOIN ' . $this->db->table('users') . ' u ON u.id = t.user_id '
            . 'WHERE t.token_hash = :hash',
            ['hash' => hash('sha256', $token)]
        );

        if ($row === null) {
            throw new HttpException(401, 'Invalid token');
        }
        if ($row['revoked_at'] !== null) {
            throw new HttpException(401, 'Token has been revoked');
        }
        if ($row['expires_at'] !== null && $row['expires_at'] < date('Y-m-d H:i:s')) {
            throw new HttpException(401, 'Token has expired');
        }
        if (!(bool) $row['is_active']) {
            throw new HttpException(401, 'User account is disabled');
        }

        $this->db->update('mcp_tokens', [
            'last_used_at' => date('Y-m-d H:i:s'),
            'last_ip' => $request->ip(),
        ], 'id = :id', ['id' => $row['token_id']]);
        $this->db->query('UPDATE ' . $this->db->table('mcp_tokens') . ' SET request_count = request_count + 1 WHERE id = :id', ['id' => $row['token_id']]);

        $scopes = array_filter(explode(',', (string) $row['scopes']));
        $projectIds = $row['project_ids'] !== null ? json_decode((string) $row['project_ids'], true) : null;

        $user = [
            'id' => $row['user_id'],
            'name' => $row['name'],
            'email' => $row['email'],
            'role' => $row['role'],
            'is_active' => $row['is_active'],
            'password_hash' => $row['password_hash'],
        ];

        return new McpContext($user, (int) $row['token_id'], $scopes, is_array($projectIds) ? $projectIds : null);
    }
}
