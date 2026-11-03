<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;

/**
 * Typed get/set over the `settings` key/value table, with transparent
 * AES-256-CBC encryption for secrets (SMTP password) keyed off app.key.
 */
final class SettingsService
{
    private ?array $cache = null;

    public function __construct(private Database $db, private string $appKey)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->loadCache();
        if (!array_key_exists($key, $this->cache)) {
            return $default;
        }
        [$value, $isSecret] = $this->cache[$key];
        if ($value === null) {
            return $default;
        }
        return $isSecret ? $this->decrypt($value) : $value;
    }

    public function set(string $key, mixed $value, bool $secret = false): void
    {
        $stored = $secret && $value !== null && $value !== '' ? $this->encrypt((string) $value) : $value;

        $exists = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('settings') . ' WHERE `key` = :k',
            ['k' => $key]
        );

        if ((int) $exists > 0) {
            $this->db->update(
                'settings',
                ['value' => $stored, 'is_secret' => $secret ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s')],
                '`key` = :k',
                ['k' => $key]
            );
        } else {
            $this->db->insert('settings', [
                'key' => $key,
                'value' => $stored,
                'is_secret' => $secret ? 1 : 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $this->cache = null;
    }

    public function all(string $prefix = ''): array
    {
        $this->loadCache();
        $result = [];
        foreach ($this->cache as $key => [$value, $isSecret]) {
            if ($prefix !== '' && !str_starts_with($key, $prefix)) {
                continue;
            }
            $result[$key] = $isSecret ? ($value !== null ? '••••••••' : null) : $value;
        }
        return $result;
    }

    public function smtp(): array
    {
        return [
            'enabled' => (bool) $this->get('smtp.enabled', false),
            'host' => (string) $this->get('smtp.host', ''),
            'port' => (int) $this->get('smtp.port', 587),
            'encryption' => (string) $this->get('smtp.encryption', 'tls'),
            'username' => (string) $this->get('smtp.username', ''),
            'password' => (string) $this->get('smtp.password', ''),
            'timeout' => (int) $this->get('smtp.timeout', 10),
            'from_name' => (string) $this->get('mail.from_name', 'Joseph'),
            'from_email' => (string) $this->get('mail.from_email', ''),
        ];
    }

    private function loadCache(): void
    {
        if ($this->cache !== null) {
            return;
        }
        $rows = $this->db->fetchAll('SELECT `key`, `value`, is_secret FROM ' . $this->db->table('settings'));
        $this->cache = [];
        foreach ($rows as $row) {
            $this->cache[$row['key']] = [$row['value'], (bool) $row['is_secret']];
        }
    }

    private function encrypt(string $plain): string
    {
        $key = hash('sha256', $this->appKey, true);
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . (string) $cipher);
    }

    private function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 17) {
            return '';
        }
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $key = hash('sha256', $this->appKey, true);
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $plain === false ? '' : $plain;
    }
}
