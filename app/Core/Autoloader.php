<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Hand-written PSR-4-ish autoloader. No Composer. Maps the Joseph\ namespace
 * to app/, and the Joseph\Database\ namespace to database/, so migrations
 * (which live outside app/) resolve too.
 */
final class Autoloader
{
    private static string $baseDir;

    public static function register(string $baseDir): void
    {
        self::$baseDir = rtrim($baseDir, '/');
        spl_autoload_register([self::class, 'load']);
    }

    public static function load(string $class): void
    {
        if (!str_starts_with($class, 'Joseph\\')) {
            return;
        }

        $relative = substr($class, strlen('Joseph\\'));

        // Joseph\Database\* lives in database/, everything else in app/.
        if (str_starts_with($relative, 'Database\\')) {
            $relative = substr($relative, strlen('Database\\'));
            $path = self::$baseDir . '/database/' . str_replace('\\', '/', $relative) . '.php';
        } else {
            $path = self::$baseDir . '/app/' . str_replace('\\', '/', $relative) . '.php';
        }

        if (is_file($path)) {
            require $path;
        }
    }
}
