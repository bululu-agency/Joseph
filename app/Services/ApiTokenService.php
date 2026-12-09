<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Personal access tokens for the REST API (/api/v1) and the MCP endpoint.
 * One token works for both; its scopes and project restriction apply to
 * every request it makes.
 *
 *   read   GET endpoints                    write  create/update/move/delete
 *   crm    contacts, interactions, metrics  admin  manage webhooks
 */
final class ApiTokenService
{
    public const SCOPES = [
        'read' => 'Read projects, boards, tasks and comments',
        'write' => 'Create and change tasks, columns, comments and projects',
        'crm' => 'CRM contacts, interactions and pipeline metrics',
        'admin' => 'Manage webhooks',
    ];

    public function __construct(private Database $db, private ProjectService $projects)
    {
    }

    /** @return list<array<string, mixed>> */
    public function list(?int $userId = null): array
    {
        $sql = 'SELECT t.*, u.name AS user_name FROM ' . $this->db->table('mcp_tokens') . ' t '
            . 'JOIN ' . $this->db->table('users') . ' u ON u.id = t.user_id';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE t.user_id = :u';
            $params['u'] = $userId;
        }
        $rows = $this->db->fetchAll($sql . ' ORDER BY t.created_at DESC', $params);

        $names = [];
        foreach ($this->db->fetchAll('SELECT id, name FROM ' . $this->db->table('projects')) as $p) {
            $names[(int) $p['id']] = $p['name'];
        }

        return array_map(function (array $t) use ($names) {
            $ids = $t['project_ids'] !== null ? json_decode((string) $t['project_ids'], true) : null;
            return [
                'id' => (int) $t['id'],
                'user_id' => (int) $t['user_id'],
                'user_name' => $t['user_name'],
                'name' => $t['name'],
                'prefix' => $t['token_prefix'],
                'scopes' => array_values(array_filter(explode(',', (string) $t['scopes']))),
                'projects' => is_array($ids)
                    ? array_map(static fn ($id) => ['id' => (int) $id, 'name' => $names[(int) $id] ?? '(deleted project)'], $ids)
                    : null,
                'last_used_at' => $t['last_used_at'],
                'last_client' => $t['last_client'],
                'request_count' => (int) $t['request_count'],
                'expires_at' => $t['expires_at'],
                'revoked_at' => $t['revoked_at'],
                'created_at' => $t['created_at'],
            ];
        }, $rows);
    }

    /**
     * @param list<string>   $scopes
     * @param list<int>|null $projectIds null = every project the user can access
     * @return array{id: int, token: string}
     */
    public function create(array $targetUser, int $actorId, string $name, array $scopes, ?array $projectIds, int $expiresInDays): array
    {
        $scopes = array_values(array_intersect(array_keys(self::SCOPES), $scopes));
        if ($scopes === []) {
            throw new HttpException(422, t('tokens.scope_required'));
        }

        $encodedProjects = null;
        if ($projectIds !== null) {
            $projectIds = array_values(array_unique(array_map('intval', $projectIds)));
            if ($projectIds === []) {
                throw new HttpException(422, t('tokens.project_required'));
            }
            $visible = $this->projects->visibleIds($targetUser);
            $bad = array_diff($projectIds, $visible);
            if ($bad !== []) {
                throw new HttpException(422, t('tokens.user_no_access', ['projects' => implode(', ', $bad)]));
            }
            $encodedProjects = json_encode($projectIds);
        }

        $raw = 'jp_mcp_' . bin2hex(random_bytes(24));
        $id = $this->db->insert('mcp_tokens', [
            'user_id' => $targetUser['id'],
            'created_by' => $actorId,
            'name' => $name,
            'kind' => 'pat',
            'token_hash' => hash('sha256', $raw),
            'token_prefix' => substr($raw, 0, 12),
            'scopes' => implode(',', $scopes),
            'project_ids' => $encodedProjects,
            'expires_at' => $expiresInDays > 0 ? date('Y-m-d H:i:s', time() + $expiresInDays * 86400) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return ['id' => $id, 'token' => $raw];
    }
}
