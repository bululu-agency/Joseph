<?php

declare(strict_types=1);

namespace Joseph\Agent\Config;

use Joseph\Core\Crypto;
use Joseph\Core\Database;
use Joseph\Core\HttpException;

final class ConnectionRepository
{
    public const PROVIDERS = ['anthropic', 'openai_compatible', 'openrouter'];

    private const DEFAULT_URLS = [
        'anthropic' => 'https://api.anthropic.com',
        'openrouter' => 'https://openrouter.ai/api/v1',
    ];

    public function __construct(private Database $db, private Crypto $crypto)
    {
    }

    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM ' . $this->db->table('agent_connections') . ' ORDER BY name');
        return array_map([$this, 'toPublicArray'], $rows);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('agent_connections') . ' WHERE id = :id', ['id' => $id]);
    }

    public function findPublic(int $id): ?array
    {
        $row = $this->find($id);
        return $row === null ? null : $this->toPublicArray($row);
    }

    /** Row with decrypted `api_key` and `extra_headers`; never send this to a client. */
    public function withSecrets(int $id): ?array
    {
        $row = $this->find($id);
        if ($row === null) {
            return null;
        }
        $row['api_key'] = $row['api_key_enc'] ? $this->crypto->decrypt($row['api_key_enc']) : '';
        $headers = $row['extra_headers_enc'] ? json_decode($this->crypto->decrypt($row['extra_headers_enc']), true) : [];
        $row['extra_headers'] = is_array($headers) ? $headers : [];
        unset($row['api_key_enc'], $row['extra_headers_enc']);
        return $row;
    }

    public function save(array $input, ?int $id, int $userId): array
    {
        $provider = (string) ($input['provider'] ?? '');
        if (!in_array($provider, self::PROVIDERS, true)) {
            throw new HttpException(422, 'Unknown provider');
        }
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new HttpException(422, 'Name is required');
        }
        $baseUrl = trim((string) ($input['base_url'] ?? '')) ?: (self::DEFAULT_URLS[$provider] ?? '');
        if (!preg_match('#^https?://[^\s]+$#i', $baseUrl)) {
            throw new HttpException(422, 'Base URL must start with http:// or https://');
        }

        $data = [
            'name' => mb_substr($name, 0, 100),
            'provider' => $provider,
            'base_url' => rtrim($baseUrl, '/'),
            'supports_reasoning_effort' => !empty($input['supports_reasoning_effort']) ? 1 : 0,
            'allow_private_network' => !empty($input['allow_private_network']) ? 1 : 0,
            'timeout_sec' => max(10, min(600, (int) ($input['timeout_sec'] ?? 120))),
            'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $key = trim((string) ($input['api_key'] ?? ''));
        if ($key !== '') {
            $data['api_key_enc'] = $this->crypto->encrypt($key);
            $data['api_key_hint'] = Crypto::hint($key);
        } elseif (!empty($input['clear_api_key'])) {
            $data['api_key_enc'] = null;
            $data['api_key_hint'] = null;
        }

        if (array_key_exists('extra_headers', $input)) {
            $headers = is_array($input['extra_headers']) ? $input['extra_headers'] : [];
            $headers = array_filter($headers, static fn ($v, $k) => is_string($k) && preg_match('/^[A-Za-z0-9-]{1,60}$/', $k) && is_string($v), ARRAY_FILTER_USE_BOTH);
            $data['extra_headers_enc'] = $headers === [] ? null : $this->crypto->encrypt(json_encode($headers));
        }

        if ($id === null) {
            $data['created_by'] = $userId > 0 ? $userId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $id = $this->db->insert('agent_connections', $data);
        } else {
            $this->db->update('agent_connections', $data, 'id = :id', ['id' => $id]);
        }
        return $this->findPublic($id);
    }

    public function delete(int $id): void
    {
        $this->db->delete('agent_connections', 'id = :id', ['id' => $id]);
    }

    public function recordTest(int $id, bool $ok, ?string $error): void
    {
        $this->db->update('agent_connections', [
            'last_test_at' => date('Y-m-d H:i:s'),
            'last_test_ok' => $ok ? 1 : 0,
            'last_test_error' => $error === null ? null : mb_substr($error, 0, 500),
        ], 'id = :id', ['id' => $id]);
    }

    public function toPublicArray(array $row): array
    {
        unset($row['api_key_enc'], $row['extra_headers_enc'], $row['api_key'], $row['extra_headers']);
        $row['has_api_key'] = !empty($row['api_key_hint']);
        return $row;
    }
}
