<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Loads config/config.php (an array) and exposes dotted-key lookups.
 */
final class Config
{
    private static array $items = [];
    private static bool $loaded = false;

    public static function load(string $file): void
    {
        self::$items = is_file($file) ? require $file : [];
        self::$loaded = true;
    }

    public static function isLoaded(): bool
    {
        return self::$loaded;
    }

    public static function get(string $dottedKey, mixed $default = null): mixed
    {
        $segments = explode('.', $dottedKey);
        $value = self::$items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public static function has(string $dottedKey): bool
    {
        $sentinel = '__joseph_missing__';
        return self::get($dottedKey, $sentinel) !== $sentinel;
    }

    public static function all(): array
    {
        return self::$items;
    }
}
