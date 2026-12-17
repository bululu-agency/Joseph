<?php

declare(strict_types=1);

namespace Joseph\Agent\Mcp;

use Joseph\Services\HttpClient;

/** Minimal MCP client over Streamable HTTP. SSE replies are read as a whole body; no stream is ever held open. */
final class McpHttpClient
{
    private const PROTOCOLS = ['2025-06-18', '2025-03-26'];
    private const MAX_BODY = 2 * 1024 * 1024;

    private bool $initialized = false;
    private ?string $sessionId = null;
    private string $protocol = '2025-06-18';
    private int $nextId = 1;

    /** @param array $server row with decrypted `auth_secret` */
    public function __construct(private HttpClient $http, private array $server)
    {
    }

    /** @throws McpClientException */
    public function listTools(): array
    {
        $this->ensureInitialized();
        $tools = [];
        $cursor = null;
        for ($page = 0; $page < 10; $page++) {
            $result = $this->request('tools/list', $cursor !== null ? ['cursor' => $cursor] : new \stdClass());
            foreach ($result['tools'] ?? [] as $t) {
                $tools[] = [
                    'name' => (string) $t['name'],
                    'description' => (string) ($t['description'] ?? ''),
                    'inputSchema' => $t['inputSchema'] ?? ['type' => 'object'],
                    'annotations' => $t['annotations'] ?? [],
                ];
            }
            $cursor = $result['nextCursor'] ?? null;
            if ($cursor === null) {
                break;
            }
        }
        return $tools;
    }

    /** @return array{text:string,isError:bool} @throws McpClientException */
    public function callTool(string $name, array $args): array
    {
        $this->ensureInitialized();
        $result = $this->request('tools/call', ['name' => $name, 'arguments' => $args === [] ? new \stdClass() : $args]);
        $parts = [];
        foreach ($result['content'] ?? [] as $item) {
            $parts[] = match ($item['type'] ?? '') {
                'text' => (string) $item['text'],
                'image' => '[image omitted]',
                'audio' => '[audio omitted]',
                default => '[' . ($item['type'] ?? 'content') . ' omitted]',
            };
        }
        return ['text' => implode("\n", $parts), 'isError' => !empty($result['isError'])];
    }

    private function ensureInitialized(): void
    {
        if ($this->initialized) {
            return;
        }
        $last = null;
        foreach (self::PROTOCOLS as $version) {
            try {
                $result = $this->rpc('initialize', [
                    'protocolVersion' => $version,
                    'capabilities' => new \stdClass(),
                    'clientInfo' => ['name' => 'joseph-agent', 'version' => '1.0'],
                ], false);
                $this->protocol = (string) ($result['protocolVersion'] ?? $version);
                $this->initialized = true;
                $this->notify('notifications/initialized');
                return;
            } catch (McpClientException $e) {
                $last = $e;
            }
        }
        throw $last ?? new McpClientException('Initialization failed');
    }

    private function request(string $method, array|\stdClass $params): array
    {
        try {
            return $this->rpc($method, $params, true);
        } catch (McpClientException $e) {
            if ($e->status === 404 && $this->sessionId !== null) {
                $this->initialized = false;
                $this->sessionId = null;
                $this->ensureInitialized();
                return $this->rpc($method, $params, true);
            }
            throw $e;
        }
    }

    private function notify(string $method): void
    {
        $this->post(['jsonrpc' => '2.0', 'method' => $method], true);
    }

    private function rpc(string $method, array|\stdClass $params, bool $versioned): array
    {
        $id = $this->nextId++;
        $resp = $this->post(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params], $versioned);
        $msg = $this->extractMessage($resp, $id);
        if (isset($msg['error'])) {
            throw new McpClientException((string) ($msg['error']['message'] ?? 'MCP error'), $resp['status']);
        }
        return (array) ($msg['result'] ?? []);
    }

    private function post(array $payload, bool $versioned): array
    {
        $headers = [
            'content-type' => 'application/json',
            'accept' => 'application/json, text/event-stream',
        ];
        if ($versioned) {
            $headers['mcp-protocol-version'] = $this->protocol;
        }
        if ($this->sessionId !== null) {
            $headers['mcp-session-id'] = $this->sessionId;
        }
        if (!empty($this->server['auth_header_name']) && !empty($this->server['auth_secret'])) {
            $headers[$this->server['auth_header_name']] = $this->server['auth_secret'];
        }

        $resp = $this->http->request(
            'POST',
            (string) $this->server['url'],
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $headers,
            (int) ($this->server['timeout_sec'] ?? 30),
            (bool) ($this->server['allow_private_network'] ?? false)
        );

        if ($resp['status'] === null) {
            throw new McpClientException('Could not reach the MCP server: ' . ($resp['error'] ?? 'unknown error'));
        }
        if (!$resp['ok']) {
            throw new McpClientException('MCP server answered HTTP ' . $resp['status'], $resp['status']);
        }
        if (isset($resp['headers']['mcp-session-id'])) {
            $this->sessionId = $resp['headers']['mcp-session-id'];
        }
        if (strlen($resp['body']) > self::MAX_BODY) {
            throw new McpClientException('MCP response too large');
        }
        return $resp;
    }

    private function extractMessage(array $resp, int $id): array
    {
        $type = strtolower($resp['headers']['content-type'] ?? '');
        if (str_contains($type, 'text/event-stream')) {
            foreach (preg_split('/\r?\n\r?\n/', $resp['body']) as $event) {
                $data = '';
                foreach (preg_split('/\r?\n/', $event) as $line) {
                    if (str_starts_with($line, 'data:')) {
                        $data .= ltrim(substr($line, 5));
                    }
                }
                $msg = $data !== '' ? json_decode($data, true) : null;
                if (is_array($msg) && ($msg['id'] ?? null) === $id) {
                    return $msg;
                }
            }
            throw new McpClientException('No matching response in the event stream');
        }

        $msg = json_decode($resp['body'], true);
        if (!is_array($msg)) {
            throw new McpClientException('The MCP server returned an invalid response');
        }
        return $msg;
    }
}
