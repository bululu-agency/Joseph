<?php

declare(strict_types=1);

namespace Joseph\Agent\Mcp;

use Joseph\Agent\Config\AgentConfigRepository;
use Joseph\Core\Crypto;
use Joseph\Core\Database;
use Joseph\Core\HttpException;
use Joseph\Services\HttpClient;
use Joseph\Services\SettingsService;

final class McpServerRepository
{
    /** @var array<int, McpHttpClient> */
    private array $clients = [];

    public function __construct(private Database $db, private Crypto $crypto, private HttpClient $http, private SettingsService $settings)
    {
    }

    public function listScope(?int $projectId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('agent_mcp_servers') . ' WHERE scope_key = :k ORDER BY slug',
            ['k' => AgentConfigRepository::scopeKey($projectId)]
        );
        return array_map([$this, 'toPublicArray'], $rows);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('agent_mcp_servers') . ' WHERE id = :id', ['id' => $id]);
    }

    public function forProject(int $projectId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('agent_mcp_servers') . ' WHERE is_enabled = 1 AND scope_key IN (\'global\', :p) ORDER BY slug',
            ['p' => AgentConfigRepository::scopeKey($projectId)]
        );
        $bySlug = [];
        foreach ($rows as $row) {
            if (!isset($bySlug[$row['slug']]) || $row['scope_key'] !== 'global') {
                $bySlug[$row['slug']] = $row;
            }
        }
        return array_values($bySlug);
    }

    public function save(?int $projectId, array $input, ?int $id, int $userId): array
    {
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        if (!preg_match('/^[a-z0-9]{1,30}$/', $slug)) {
            throw new HttpException(422, 'Slug may only contain a-z and 0-9 (max 30 characters)');
        }
        $name = trim((string) ($input['name'] ?? ''));
        $url = trim((string) ($input['url'] ?? ''));
        if ($name === '') {
            throw new HttpException(422, 'Name is required');
        }
        if (!preg_match('#^https?://\S+$#i', $url)) {
            throw new HttpException(422, 'URL must start with http:// or https://');
        }
        $approval = in_array($input['require_approval'] ?? 'writes', ['never', 'writes', 'always'], true) ? $input['require_approval'] ?? 'writes' : 'writes';

        $data = [
            'slug' => $slug,
            'name' => mb_substr($name, 0, 100),
            'url' => $url,
            'auth_header_name' => ($h = trim((string) ($input['auth_header_name'] ?? ''))) !== '' ? mb_substr($h, 0, 60) : null,
            'require_approval' => $approval,
            'allow_private_network' => !empty($input['allow_private_network']) ? 1 : 0,
            'timeout_sec' => max(5, min(120, (int) ($input['timeout_sec'] ?? 30))),
            'is_enabled' => array_key_exists('is_enabled', $input) ? (!empty($input['is_enabled']) ? 1 : 0) : 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (array_key_exists('enabled_tools', $input)) {
            $tools = $input['enabled_tools'];
            $data['enabled_tools'] = is_array($tools) ? json_encode(array_values(array_filter($tools, 'is_string'))) : null;
        }
        $secret = trim((string) ($input['auth_secret'] ?? ''));
        if ($secret !== '') {
            $data['auth_secret_enc'] = $this->crypto->encrypt($secret);
        } elseif (!empty($input['clear_auth_secret'])) {
            $data['auth_secret_enc'] = null;
        }

        $dupe = $this->db->fetchColumn(
            'SELECT id FROM ' . $this->db->table('agent_mcp_servers') . ' WHERE scope_key = :k AND slug = :s',
            ['k' => AgentConfigRepository::scopeKey($projectId), 's' => $slug]
        );
        if ($dupe !== false && $dupe !== null && (int) $dupe !== (int) $id) {
            throw new HttpException(422, 'An MCP server with that slug already exists');
        }

        if ($id === null) {
            $data += [
                'scope_key' => AgentConfigRepository::scopeKey($projectId),
                'project_id' => $projectId,
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $id = $this->db->insert('agent_mcp_servers', $data);
        } else {
            $this->db->update('agent_mcp_servers', $data, 'id = :id', ['id' => $id]);
            unset($this->clients[$id]);
        }
        return $this->toPublicArray($this->find($id));
    }

    public function delete(int $id): void
    {
        $this->db->delete('agent_mcp_servers', 'id = :id', ['id' => $id]);
        unset($this->clients[$id]);
    }

    public function client(array $server): McpHttpClient
    {
        $id = (int) $server['id'];
        if (!isset($this->clients[$id])) {
            $server['auth_secret'] = empty($server['auth_secret_enc']) ? '' : $this->crypto->decrypt($server['auth_secret_enc']);
            $this->clients[$id] = new McpHttpClient($this->http, $server);
        }
        return $this->clients[$id];
    }

    /** @return array{ok:bool,error:?string,tools:int} */
    public function refreshTools(int $id): array
    {
        $server = $this->find($id);
        if ($server === null) {
            throw new HttpException(404, 'MCP server not found');
        }
        unset($this->clients[$id]);
        try {
            $tools = $this->client($server)->listTools();
            $this->db->update('agent_mcp_servers', [
                'tools_cache' => json_encode($tools, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'tools_cached_at' => date('Y-m-d H:i:s'),
                'last_error' => null,
            ], 'id = :id', ['id' => $id]);
            return ['ok' => true, 'error' => null, 'tools' => count($tools)];
        } catch (\Throwable $e) {
            $retryAt = date('Y-m-d H:i:s', time() - (int) $this->settings->get('agent.mcp_cache_ttl', 86400) + 300);
            $this->db->update('agent_mcp_servers', ['last_error' => mb_substr($e->getMessage(), 0, 500), 'tools_cached_at' => $retryAt], 'id = :id', ['id' => $id]);
            return ['ok' => false, 'error' => $e->getMessage(), 'tools' => 0];
        }
    }

    public function isCacheStale(array $server): bool
    {
        if ($server['tools_cached_at'] === null) {
            return true;
        }
        return strtotime((string) $server['tools_cached_at']) < time() - (int) $this->settings->get('agent.mcp_cache_ttl', 86400);
    }

    public function toPublicArray(array $row): array
    {
        $row['has_auth_secret'] = !empty($row['auth_secret_enc']);
        $cache = $row['tools_cache'] !== null ? (json_decode((string) $row['tools_cache'], true) ?: []) : [];
        $row['tools'] = array_map(static fn (array $t) => ['name' => $t['name'], 'description' => $t['description']], $cache);
        $row['enabled_tools'] = $row['enabled_tools'] !== null ? json_decode((string) $row['enabled_tools'], true) : null;
        unset($row['auth_secret_enc'], $row['tools_cache']);
        return $row;
    }
}
