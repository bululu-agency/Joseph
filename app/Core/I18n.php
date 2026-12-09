<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Translations. Messages live in lang/<locale>/*.php — each file returns a
 * flat ['area.key' => 'text'] array; all files of a locale are merged, so
 * each feature area owns its own file. English is the fallback for any key
 * a locale lacks, and the key itself is the last resort.
 *
 * Placeholders: {name}. Plurals: "one form|other form" with a {count} param.
 * Keys starting with "js." are also shipped to the browser (see jsMessages()).
 */
final class I18n
{
    public const SUPPORTED = ['en' => 'English', 'es' => 'Español', 'pt' => 'Português'];
    public const DEFAULT = 'en';
    public const COOKIE = 'joseph_locale';

    private static string $locale = self::DEFAULT;
    private static string $dir = '';
    /** @var array<string, array<string, string>> */
    private static array $cache = [];

    public static function boot(string $langDir): void
    {
        self::$dir = rtrim($langDir, '/');
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    public static function set(string $locale): void
    {
        self::$locale = isset(self::SUPPORTED[$locale]) ? $locale : self::DEFAULT;
    }

    /** Run $fn with another locale (e.g. rendering an email for its recipient). */
    public static function with(string $locale, callable $fn): mixed
    {
        $previous = self::$locale;
        self::set($locale);
        try {
            return $fn();
        } finally {
            self::$locale = $previous;
        }
    }

    /**
     * Picks the locale for a request: the signed-in user's choice, then the
     * remembered cookie (login page, after logout), then the browser's
     * Accept-Language, then English. The token API and MCP are always English.
     */
    public static function detect(Request $request, ?array $user): string
    {
        $path = $request->path();
        if (str_starts_with($path, '/api/v1') || str_starts_with($path, '/mcp')) {
            return self::DEFAULT;
        }
        if (!empty($user['locale']) && isset(self::SUPPORTED[$user['locale']])) {
            return $user['locale'];
        }
        $cookie = $request->cookie(self::COOKIE);
        if ($cookie !== null && isset(self::SUPPORTED[$cookie])) {
            return $cookie;
        }
        return self::fromAcceptLanguage((string) $request->header('Accept-Language')) ?? self::DEFAULT;
    }

    public static function fromAcceptLanguage(string $header): ?string
    {
        $best = null;
        $bestQ = 0.0;
        foreach (explode(',', $header) as $part) {
            if (preg_match('/^\s*([a-zA-Z]{2})(?:-[a-zA-Z0-9-]+)?\s*(?:;\s*q=([0-9.]+))?\s*$/', $part, $m) !== 1) {
                continue;
            }
            $lang = strtolower($m[1]);
            $q = isset($m[2]) ? (float) $m[2] : 1.0;
            if (isset(self::SUPPORTED[$lang]) && $q > $bestQ) {
                $best = $lang;
                $bestQ = $q;
            }
        }
        return $best;
    }

    public static function t(string $key, array $params = []): string
    {
        $text = self::messages(self::$locale)[$key]
            ?? self::messages(self::DEFAULT)[$key]
            ?? $key;
        return self::format($text, $params);
    }

    /** Placeholder + plural substitution; shared logic mirrored in frontend/lib/i18n.js. */
    public static function format(string $text, array $params = []): string
    {
        if (isset($params['count']) && str_contains($text, '|')) {
            $forms = explode('|', $text);
            $text = ((int) $params['count'] === 1) ? $forms[0] : ($forms[1] ?? $forms[0]);
        }
        foreach ($params as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }
        return $text;
    }

    /** Messages the browser needs: every "js." key, in the active locale over the English fallback. */
    public static function jsMessages(): array
    {
        $merged = array_merge(self::messages(self::DEFAULT), self::messages(self::$locale));
        return array_filter($merged, static fn ($k) => str_starts_with($k, 'js.'), ARRAY_FILTER_USE_KEY);
    }

    /** @return array<string, string> */
    private static function messages(string $locale): array
    {
        if (!isset(self::$cache[$locale])) {
            $all = [];
            foreach (glob(self::$dir . '/' . $locale . '/*.php') ?: [] as $file) {
                $all += (array) (require $file);
            }
            self::$cache[$locale] = $all;
        }
        return self::$cache[$locale];
    }
}
