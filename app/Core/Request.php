<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Wraps $_GET/$_POST/$_SERVER/php://input behind a small, testable API.
 */
final class Request
{
    private ?array $jsonCache = null;
    private array $query;
    private array $post;
    private array $server;

    public function __construct(array $query, array $post, array $server, private array $cookies = [])
    {
        $this->query = $query;
        $this->post = $post;
        $this->server = $server;
    }

    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_SERVER, $_COOKIE);
    }

    public function method(): string
    {
        $method = strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
        // Allow HTML forms (which only support GET/POST) to express PUT/PATCH/DELETE.
        $override = $this->post['_method'] ?? $this->header('X-HTTP-Method-Override');
        if ($method === 'POST' && is_string($override) && $override !== '') {
            return strtoupper($override);
        }
        return $method;
    }

    public function path(): string
    {
        if (isset($this->query['r'])) {
            $path = '/' . ltrim((string) $this->query['r'], '/');
        } else {
            $uri = $this->server['REQUEST_URI'] ?? '/';
            $path = (string) parse_url($uri, PHP_URL_PATH);
        }

        $path = rtrim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path(), '/api/') || str_starts_with($this->path(), '/mcp');
    }

    public function wantsJson(): bool
    {
        if ($this->isApi()) {
            return true;
        }
        $accept = (string) $this->header('Accept');
        return str_contains($accept, 'application/json');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }
        return $this->query[$key] ?? $default;
    }

    public function json(): array
    {
        if ($this->jsonCache !== null) {
            return $this->jsonCache;
        }
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') {
            return $this->jsonCache = [];
        }
        $decoded = json_decode($raw, true);
        return $this->jsonCache = is_array($decoded) ? $decoded : [];
    }

    public function rawBody(): string
    {
        return file_get_contents('php://input') ?: '';
    }

    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json());
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . str_replace('-', '_', strtoupper($name));
        if ($key === 'HTTP_CONTENT_TYPE') {
            $key = 'CONTENT_TYPE';
        }
        return $this->server[$key] ?? null;
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isSecure(): bool
    {
        if (($this->server['HTTPS'] ?? '') !== '') {
            return true;
        }
        return ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    /** True for http://localhost, 127.0.0.1 and [::1] — dev setups that cannot have TLS. */
    public function isLoopbackHost(): bool
    {
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($this->server['HTTP_HOST'] ?? '')));
        return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('Authorization');
        if ($auth && preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
            return trim($m[1]);
        }
        return null;
    }
}
