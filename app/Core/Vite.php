<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Reads the Vite build manifest and emits the <script>/<link> tags needed
 * to boot the island mounter. Falls back to a dev-server pointer when
 * storage/vite.hot exists and app.debug is true, and to an admin-visible
 * banner when no build exists at all.
 */
final class Vite
{
    private ?array $manifest = null;

    public function __construct(
        private string $publicDir,
        private string $storageDir,
        private string $buildPath = '/assets/build'
    ) {
    }

    public function isBuilt(): bool
    {
        return is_file($this->manifestPath());
    }

    public function isDev(): bool
    {
        return Config::get('app.debug', false) === true && is_file($this->storageDir . '/vite.hot');
    }

    public function devServerUrl(): string
    {
        $content = trim((string) @file_get_contents($this->storageDir . '/vite.hot'));
        return $content !== '' ? $content : 'http://localhost:5173';
    }

    public function tags(string $entry = 'main.js'): string
    {
        if ($this->isDev()) {
            $base = $this->devServerUrl();
            return '<script type="module" src="' . e($base) . '/@vite/client"></script>' . "\n"
                . '<script type="module" src="' . e($base) . '/' . e($entry) . '"></script>';
        }

        if (!$this->isBuilt()) {
            return '<!-- Frontend assets are missing. Deploy the release zip, not the git checkout. -->';
        }

        $manifest = $this->loadManifest();
        $chunk = $manifest[$entry] ?? null;
        if ($chunk === null) {
            return '<!-- Vite manifest entry not found: ' . e($entry) . ' -->';
        }

        $html = [];
        foreach ($chunk['css'] ?? [] as $css) {
            $html[] = '<link rel="stylesheet" href="' . e(asset($this->buildPath . '/' . $css)) . '">';
        }
        foreach ($chunk['imports'] ?? [] as $importKey) {
            $imported = $manifest[$importKey] ?? null;
            if ($imported !== null) {
                $html[] = '<link rel="modulepreload" href="' . e(asset($this->buildPath . '/' . $imported['file'])) . '">';
            }
        }
        $html[] = '<script type="module" src="' . e(asset($this->buildPath . '/' . $chunk['file'])) . '"></script>';

        return implode("\n", $html);
    }

    public function version(): string
    {
        $path = dirname($this->publicDir) . '/VERSION';
        $v = is_file($path) ? trim((string) file_get_contents($path)) : '';
        return $v !== '' ? $v : 'dev';
    }

    private function manifestPath(): string
    {
        return $this->publicDir . $this->buildPath . '/.vite/manifest.json';
    }

    private function loadManifest(): array
    {
        if ($this->manifest !== null) {
            return $this->manifest;
        }
        $json = @file_get_contents($this->manifestPath());
        $decoded = $json !== false ? json_decode($json, true) : null;
        return $this->manifest = is_array($decoded) ? $decoded : [];
    }
}
