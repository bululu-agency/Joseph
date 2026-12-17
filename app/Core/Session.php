<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Thin wrapper around PHP sessions with hardened defaults and a small
 * flash-message helper.
 */
final class Session
{
    public static function start(array $cfg): void
    {
        $path = $cfg['path'] ?? null;
        if ($path && !is_dir($path)) {
            @mkdir($path, 0775, true);
        }
        if ($path) {
            session_save_path($path);
        }

        session_name($cfg['name'] ?? 'joseph_sid');

        $secure = (bool) (($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => (int) ($cfg['lifetime'] ?? 7200),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $secure,
        ]);

        ini_set('session.use_strict_mode', '1');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function release(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    /**
     * Set a flash message when $message is given; otherwise read-and-clear
     * whatever is stored for $key.
     */
    public static function flash(string $key, ?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return $message;
        }

        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
