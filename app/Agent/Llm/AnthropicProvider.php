<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

use Joseph\Services\HttpClient;

final class AnthropicProvider implements LlmProvider
{
    private const VERSION = '2023-06-01';

    public function __construct(private HttpClient $http, private array $conn)
    {
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        $body = [
            'model' => $request->model,
            'max_tokens' => $request->maxTokens,
            'system' => $this->systemBlocks($request),
            'messages' => $this->messages($request->messages),
        ];
        if ($request->tools !== []) {
            $tools = $request->tools;
            $last = count($tools) - 1;
            $tools[$last]['cache_control'] = ['type' => 'ephemeral'];
            $body['tools'] = $tools;
        }
        if ($request->effort !== 'default') {
            $body['thinking'] = ['type' => 'adaptive'];
            $body['output_config'] = ['effort' => $request->effort];
        }

        $resp = $this->send('POST', '/v1/messages', json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        $data = json_decode($resp['body'], true);
        if (!is_array($data) || !isset($data['content'])) {
            throw new LlmException('invalid_request', 'The AI provider returned an unreadable response.', null, $resp['status'], mb_substr($resp['body'], 0, 300));
        }

        $blocks = [];
        foreach ($data['content'] as $b) {
            if (($b['type'] ?? '') === 'text') {
                $blocks[] = ['type' => 'text', 'text' => (string) $b['text']];
            } elseif (($b['type'] ?? '') === 'tool_use') {
                $blocks[] = ['type' => 'tool_use', 'id' => (string) $b['id'], 'name' => (string) $b['name'], 'input' => (array) ($b['input'] ?? [])];
            }
        }

        $u = $data['usage'] ?? [];
        return new LlmResponse(
            $blocks,
            $data['content'],
            match ($data['stop_reason'] ?? 'end_turn') {
                'tool_use' => 'tool_use',
                'max_tokens' => 'max_tokens',
                'refusal' => 'refusal',
                default => 'end',
            },
            [
                'in' => (int) ($u['input_tokens'] ?? 0),
                'out' => (int) ($u['output_tokens'] ?? 0),
                'cacheRead' => (int) ($u['cache_read_input_tokens'] ?? 0),
                'cacheWrite' => (int) ($u['cache_creation_input_tokens'] ?? 0),
                'estimated' => false,
            ]
        );
    }

    public function listModels(): array
    {
        $resp = $this->send('GET', '/v1/models?limit=100', null, 20);
        $data = json_decode($resp['body'], true);
        return array_values(array_map(static fn (array $m) => (string) $m['id'], $data['data'] ?? []));
    }

    public function test(): array
    {
        try {
            return ['ok' => true, 'error' => null, 'models' => count($this->listModels())];
        } catch (LlmException $e) {
            return ['ok' => false, 'error' => $e->getMessage() . ($e->detail !== '' ? ' (' . mb_substr($e->detail, 0, 200) . ')' : ''), 'models' => 0];
        }
    }

    private function systemBlocks(LlmRequest $r): array
    {
        $blocks = [['type' => 'text', 'text' => $r->system, 'cache_control' => ['type' => 'ephemeral']]];
        if ($r->systemDynamic !== '') {
            $blocks[] = ['type' => 'text', 'text' => $r->systemDynamic];
        }
        return $blocks;
    }

    private function messages(array $canonical): array
    {
        $out = [];
        foreach ($canonical as $m) {
            $role = $m['role'] === 'assistant' ? 'assistant' : 'user';
            $content = $role === 'assistant' && !empty($m['raw']) ? $m['raw'] : $this->blocks($m['content']);
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last]['role'] === $role) {
                $out[$last]['content'] = array_merge($out[$last]['content'], $content);
            } else {
                $out[] = ['role' => $role, 'content' => $content];
            }
        }
        return $out;
    }

    private function blocks(array $blocks): array
    {
        return array_map(static function (array $b): array {
            if (($b['type'] ?? '') === 'tool_use' && ($b['input'] ?? []) === []) {
                $b['input'] = new \stdClass();
            }
            unset($b['invalid_input']);
            return $b;
        }, $blocks);
    }

    private function send(string $method, string $path, ?string $body, ?int $timeout = null): array
    {
        $headers = [
            'x-api-key' => (string) ($this->conn['api_key'] ?? ''),
            'anthropic-version' => self::VERSION,
            'content-type' => 'application/json',
        ] + (array) ($this->conn['extra_headers'] ?? []);

        $resp = $this->http->request(
            $method,
            rtrim((string) $this->conn['base_url'], '/') . $path,
            $body,
            $headers,
            $timeout ?? (int) ($this->conn['timeout_sec'] ?? 120),
            (bool) ($this->conn['allow_private_network'] ?? false)
        );
        if (!$resp['ok']) {
            throw ErrorClassifier::fromHttp($resp);
        }
        return $resp;
    }
}
