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

if (!function_exists('icon')) {
    /**
     * Server-side twin of frontend/components/ui/Icon.svelte — same name
     * -> path map, so the PHP-rendered sidebar/nav and the Svelte islands
     * draw identical icons. Keep these two maps in sync.
     */
    function icon(string $name, int $size = 18, float $strokeWidth = 1.8): string
    {
        static $paths = [
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.8c1.8.7 3 2.5 3.5 5.2"/>',
            'settings' => '<path d="M4 6h10"/><circle cx="16" cy="6" r="2"/><path d="M18 6h2"/><path d="M4 12h4"/><circle cx="10" cy="12" r="2"/><path d="M12 12h8"/><path d="M4 18h12"/><circle cx="18" cy="18" r="2"/>',
            'bell' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
            'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
            'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'kanban' => '<rect x="3" y="4" width="5" height="16" rx="1.5"/><rect x="10" y="4" width="5" height="10" rx="1.5"/><rect x="17" y="4" width="4" height="13" rx="1.5"/>',
            'deal' => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
            'more-horizontal' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
            'flag' => '<path d="M4 22V4"/><path d="M4 4h13l-2 4.5 2 4.5H4"/>',
            'user-circle' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
            'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'arrow-left' => '<path d="m15 6-6 6 6 6"/>',
            'menu' => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
            'arrow-up' => '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>',
            'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 2.5"/>',
            'calendar' => '<rect x="3" y="4.5" width="18" height="16.5" rx="2"/><path d="M3 9.5h18"/><path d="M8 2.5v4"/><path d="M16 2.5v4"/>',
            'pencil' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        ];

        $inner = $paths[$name] ?? '';
        return sprintf(
            '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="%2$s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%3$s</svg>',
            $size,
            $strokeWidth,
            $inner
        );
    }
}

if (!function_exists('initials')) {
    /**
     * Mirrors frontend/lib/format.js initials() so the server-rendered
     * sidebar and the Svelte islands compute the same avatar text.
     */
    function initials(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '?';
        }
        $parts = array_values(array_filter(preg_split('/\s+/', $name)));
        $first = mb_substr($parts[0], 0, 1);
        $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
        return mb_strtoupper($first . $last);
    }
}

if (!function_exists('t')) {
    /** Translate a key for the current user's language. See Joseph\Core\I18n. */
    function t(string $key, array $params = []): string
    {
        return \Joseph\Core\I18n::t($key, $params);
    }
}

if (!function_exists('locale')) {
    function locale(): string
    {
        return \Joseph\Core\I18n::locale();
    }
}
