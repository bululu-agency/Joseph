<?php

declare(strict_types=1);

namespace Joseph\Core;

use RuntimeException;

/**
 * Authenticated secret storage (AES-256-GCM) for provider keys and similar.
 * Format: "v1:" . base64(iv[12] . tag[16] . ciphertext).
 */
final class Crypto
{
    private const PREFIX = 'v1:';
    private string $key;

    public function __construct(string $appKey)
    {
        if ($appKey === '') {
            throw new RuntimeException('app.key is empty; set it in config/config.php');
        }
        $this->key = hash_hkdf('sha256', $appKey, 32, 'joseph-agent-secrets');
    }

    public function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($cipher === false) {
            throw new RuntimeException('Encryption failed');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            throw new RuntimeException('Unknown ciphertext version');
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 28) {
            throw new RuntimeException('Malformed ciphertext');
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) {
            throw new RuntimeException('Ciphertext failed authentication');
        }
        return $plain;
    }

    public static function hint(string $secret): string
    {
        return '…' . substr($secret, -4);
    }
}
