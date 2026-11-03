<?php

declare(strict_types=1);

namespace Joseph\Mcp;

/**
 * Per-token sliding window using a file cache (shared-hosting friendly:
 * no Redis, no extra DB writes under load).
 */
final class RateLimiter
{
    public function __construct(private string $cacheDir)
    {
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }
    }

    /**
     * Returns null when allowed, or the number of seconds to wait.
     */
    public function hit(int $tokenId, int $limitPerMinute): ?int
    {
        $path = $this->cacheDir . '/mcp-rl-' . $tokenId . '.json';
        $now = time();
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $hits = is_array($data) ? array_filter($data, static fn ($t) => $t > $now - 60) : [];

        if (count($hits) >= $limitPerMinute) {
            $oldest = min($hits);
            return max(1, 60 - ($now - $oldest));
        }

        $hits[] = $now;
        @file_put_contents($path, json_encode(array_values($hits)));
        return null;
    }
}
