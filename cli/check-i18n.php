<?php

declare(strict_types=1);

/**
 * i18n consistency check:  php cli/check-i18n.php
 *
 *  1. every locale defines exactly the keys English does (per file)
 *  2. placeholders ({name}) and plural forms ("a|b") match English
 *  3. every literal t('key') in PHP/views/Svelte exists in English
 *  4. browser code only uses "js." keys
 *
 * Exits non-zero on any problem, so it can gate CI.
 */

$root = dirname(__DIR__);
$locales = ['es', 'pt'];
$errors = [];

$load = static function (string $locale) use ($root): array {
    $out = [];
    foreach (glob("$root/lang/$locale/*.php") ?: [] as $file) {
        foreach ((array) require $file as $key => $text) {
            $out[$key] = [basename($file), (string) $text];
        }
    }
    return $out;
};

$en = $load('en');
$placeholders = static function (string $s): array {
    preg_match_all('/\{([a-z_]+)\}/i', $s, $m);
    $p = array_unique($m[1]);
    sort($p);
    return $p;
};

foreach ($locales as $locale) {
    $other = $load($locale);
    foreach ($en as $key => [$file, $text]) {
        if (!isset($other[$key])) {
            $errors[] = "[$locale] missing $key ($file)";
            continue;
        }
        $t = $other[$key][1];
        if ($placeholders($text) !== $placeholders($t)) {
            $errors[] = "[$locale] placeholder mismatch in $key: en has {" . implode('},{', $placeholders($text)) . '}';
        }
        if (substr_count($text, '|') !== substr_count($t, '|')) {
            $errors[] = "[$locale] plural forms differ in $key";
        }
        if (trim($t) === '') {
            $errors[] = "[$locale] empty translation for $key";
        }
    }
    foreach ($other as $key => [$file]) {
        if (!isset($en[$key])) {
            $errors[] = "[$locale] $key ($file) has no English source";
        }
    }
}

$scan = static function (string $dir, array $exts, string $pattern, bool $jsOnly) use ($root, $en, &$errors): void {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!in_array($f->getExtension(), $exts, true) || str_contains($f->getPathname(), 'node_modules')) {
            continue;
        }
        $src = (string) file_get_contents($f->getPathname());
        preg_match_all($pattern, $src, $m, PREG_OFFSET_CAPTURE);
        foreach ($m[1] as [$key, $offset]) {
            $line = substr_count(substr($src, 0, $offset), "\n") + 1;
            $where = str_replace("$root/", '', $f->getPathname()) . ":$line";
            if (!isset($en[$key])) {
                $errors[] = "$where uses unknown key $key";
            } elseif ($jsOnly && !str_starts_with($key, 'js.')) {
                $errors[] = "$where: browser code must use a js.* key, got $key";
            }
        }
    }
};

$scan('app', ['php'], "/(?<![\\w>:])t\\(\\s*'([a-z0-9_.]+)'/", false);
$scan('views', ['php'], "/(?<![\\w>:])t\\(\\s*'([a-z0-9_.]+)'/", false);
$scan('frontend', ['svelte', 'js'], "/(?<![\\w.])t\\(\\s*['\"`]([a-z0-9_.]+)['\"`]/", true);

if ($errors === []) {
    echo 'i18n OK: ' . count($en) . ' keys x ' . (count($locales) + 1) . " locales\n";
    exit(0);
}
echo implode("\n", array_slice($errors, 0, 200)) . "\n";
echo count($errors) . " problem(s)\n";
exit(1);
