<?php

declare(strict_types=1);

use Joseph\Core\Config;
use Joseph\Core\Csrf;
use Joseph\Core\Session;

/**
 * Global helper functions. Kept tiny and few on purpose — anything bigger
 * than a one-liner belongs in a class.
 */

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Build an application URL honoring the configured url_mode and the
     * public_prefix (when public/ is not the document root).
     */
    function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');
        $base = rtrim((string) Config::get('app.url', ''), '/');
        $mode = Config::get('app.url_mode', 'rewrite');
        $prefix = rtrim((string) Config::get('app.public_prefix', ''), '/');

        if ($mode === 'query') {
            $query = $path === '/' ? '' : ('?r=' . $path);
            return $base . $prefix . '/index.php' . $query;
        }

        return $base . $prefix . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $prefix = rtrim((string) Config::get('app.public_prefix', ''), '/');
        $base = rtrim((string) Config::get('app.url', ''), '/');
        return $base . $prefix . '/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): \Joseph\Core\Response
    {
        return \Joseph\Core\Response::redirect(url($path));
    }
}

if (!function_exists('old')) {
    /**
     * Retrieve a previous form value stashed in the session after a
     * validation failure (set by the controller before redirecting back).
     */
    function old(string $key, string $default = ''): string
    {
        $old = Session::get('_old', []);
        return (string) ($old[$key] ?? $default);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('flash')) {
    function flash(string $key): ?string
    {
        return Session::flash($key);
    }
}
