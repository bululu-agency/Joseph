<?php

declare(strict_types=1);

namespace Joseph\Agent\Skills;

use Joseph\Agent\Config\AgentConfigRepository;
use Joseph\Core\Config;
use Joseph\Core\Crypto;
use Joseph\Core\Database;
use Joseph\Core\HttpException;

final class SkillRepository
{
    public function __construct(private Database $db, private Crypto $crypto)
    {
    }

    public function listScope(?int $projectId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('agent_skills') . ' WHERE scope_key = :k ORDER BY slug',
            ['k' => AgentConfigRepository::scopeKey($projectId)]
        );
        return array_map([$this, 'toPublicArray'], $rows);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('agent_skills') . ' WHERE id = :id', ['id' => $id]);
    }

    /** Enabled skills for a project; a project slug overrides the global one. */
    public function forProject(int $projectId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('agent_skills') . ' WHERE is_enabled = 1 AND scope_key IN (\'global\', :p) ORDER BY slug',
            ['p' => AgentConfigRepository::scopeKey($projectId)]
        );
        $bySlug = [];
        foreach ($rows as $row) {
            if (!isset($bySlug[$row['slug']]) || $row['scope_key'] !== 'global') {
                $bySlug[$row['slug']] = $row;
            }
        }
        ksort($bySlug);
        return array_values($bySlug);
    }

    public function save(?int $projectId, array $input, ?int $id, int $userId): array
    {
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        if (!preg_match('/^[a-z0-9_-]{1,60}$/', $slug)) {
            throw new HttpException(422, 'Slug may only contain a-z, 0-9, "_" and "-"');
        }
        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $instructions = trim((string) ($input['instructions'] ?? ''));
        if ($name === '' || $description === '' || $instructions === '') {
            throw new HttpException(422, 'Name, description and instructions are required');
        }
        $activation = ($input['activation'] ?? 'on_demand') === 'always' ? 'always' : 'on_demand';

        $data = [
            'slug' => $slug,
            'name' => mb_substr($name, 0, 100),
            'description' => mb_substr($description, 0, 500),
            'instructions' => $instructions,
            'activation' => $activation,
            'is_enabled' => array_key_exists('is_enabled', $input) ? (!empty($input['is_enabled']) ? 1 : 0) : 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if (array_key_exists('http_tools', $input)) {
            $tools = $this->validateHttpTools($input['http_tools']);
            $data['http_tools'] = $tools === [] ? null : json_encode($tools, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $secret = trim((string) ($input['http_secret'] ?? ''));
        if ($secret !== '') {
            $data['http_secret_enc'] = $this->crypto->encrypt($secret);
        } elseif (!empty($input['clear_http_secret'])) {
            $data['http_secret_enc'] = null;
        }

        $dupe = $this->db->fetchColumn(
            'SELECT id FROM ' . $this->db->table('agent_skills') . ' WHERE scope_key = :k AND slug = :s',
            ['k' => AgentConfigRepository::scopeKey($projectId), 's' => $slug]
        );
        if ($dupe !== false && $dupe !== null && (int) $dupe !== (int) $id) {
            throw new HttpException(422, 'A skill with that slug already exists');
        }

        if ($id === null) {
            $data += [
                'scope_key' => AgentConfigRepository::scopeKey($projectId),
                'project_id' => $projectId,
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $id = $this->db->insert('agent_skills', $data);
        } else {
            $this->db->update('agent_skills', $data, 'id = :id', ['id' => $id]);
        }
        return $this->toPublicArray($this->find($id));
    }

    public function delete(int $id): void
    {
        $this->db->delete('agent_skills', 'id = :id', ['id' => $id]);
    }

    public function secretFor(array $skill): string
    {
        return empty($skill['http_secret_enc']) ? '' : $this->crypto->decrypt($skill['http_secret_enc']);
    }

    public function toPublicArray(array $row): array
    {
        $row['has_http_secret'] = !empty($row['http_secret_enc']);
        unset($row['http_secret_enc']);
        $row['http_tools'] = $row['http_tools'] !== null ? (json_decode((string) $row['http_tools'], true) ?: []) : [];
        return $row;
    }

    private function validateHttpTools(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = trim($raw) === '' ? [] : json_decode($raw, true);
        }
        if (!is_array($raw)) {
            throw new HttpException(422, 'http_tools must be a JSON array');
        }
        $debug = (bool) Config::get('app.debug', false);
        $out = [];
        foreach ($raw as $t) {
            $name = (string) ($t['name'] ?? '');
            if (!preg_match('/^[a-z0-9_]{1,40}$/', $name)) {
                throw new HttpException(422, "Invalid HTTP tool name: {$name}");
            }
            $schema = $t['input_schema'] ?? ['type' => 'object', 'properties' => new \stdClass()];
            if (!is_array($schema) && !is_object($schema)) {
                throw new HttpException(422, "Tool {$name}: input_schema must be an object");
            }
            $method = strtoupper((string) ($t['method'] ?? 'GET'));
            if (!in_array($method, ['GET', 'POST'], true)) {
                throw new HttpException(422, "Tool {$name}: method must be GET or POST");
            }
            $url = (string) ($t['url'] ?? '');
            if (!preg_match($debug ? '#^https?://\S+$#' : '#^https://\S+$#', $url)) {
                throw new HttpException(422, "Tool {$name}: url must be https");
            }
            $out[] = [
                'name' => $name,
                'description' => mb_substr((string) ($t['description'] ?? ''), 0, 500),
                'input_schema' => $schema,
                'method' => $method,
                'url' => $url,
                'mutates' => !empty($t['mutates']),
            ];
        }
        return $out;
    }
}
