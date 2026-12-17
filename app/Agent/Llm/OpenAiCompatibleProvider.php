<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

use Joseph\Services\HttpClient;

class OpenAiCompatibleProvider implements LlmProvider
{
    public function __construct(protected HttpClient $http, protected array $conn)
    {
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        $body = [
            'model' => $request->model,
            'max_tokens' => $request->maxTokens,
            'messages' => $this->messages($request),
        ];
        if ($request->tools !== []) {
            $body['tools'] = array_map(static fn (array $t) => [
                'type' => 'function',
                'function' => ['name' => $t['name'], 'description' => $t['description'], 'parameters' => $t['input_schema']],
            ], $request->tools);
        }
        $this->applyEffort($body, $request->effort);

        $resp = $this->send('POST', '/chat/completions', json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        $data = json_decode($resp['body'], true);
        if (is_array($data) && isset($data['error'])) {
            throw ErrorClassifier::fromBodyError($data);
        }
        $choice = $data['choices'][0] ?? null;
        if (!is_array($choice)) {
            throw new LlmException('invalid_request', 'The AI provider returned an unreadable response.', null, $resp['status'], mb_substr($resp['body'], 0, 300));
        }

        $msg = $choice['message'] ?? [];
        $blocks = [];
        $text = $msg['content'] ?? '';
        if (is_string($text) && $text !== '') {
            $blocks[] = ['type' => 'text', 'text' => $text];
        }
        foreach ($msg['tool_calls'] ?? [] as $i => $call) {
            $raw = (string) ($call['function']['arguments'] ?? '');
            $input = $raw === '' ? [] : json_decode($raw, true);
            $block = [
                'type' => 'tool_use',
                'id' => (string) ($call['id'] ?? 'call_' . $i),
                'name' => (string) ($call['function']['name'] ?? ''),
                'input' => is_array($input) ? $input : [],
            ];
            if (!is_array($input)) {
                $block['invalid_input'] = 'Invalid JSON arguments';
            }
            $blocks[] = $block;
        }

        $u = $data['usage'] ?? null;
        $hasToolUse = array_filter($blocks, static fn (array $b) => $b['type'] === 'tool_use') !== [];
        $finish = $choice['finish_reason'] ?? 'stop';
        return new LlmResponse(
            $blocks,
            null,
            $hasToolUse ? 'tool_use' : ($finish === 'length' ? 'max_tokens' : ($finish === 'content_filter' ? 'refusal' : 'end')),
            [
                'in' => (int) ($u['prompt_tokens'] ?? 0),
                'out' => (int) ($u['completion_tokens'] ?? 0),
                'cacheRead' => (int) ($u['prompt_tokens_details']['cached_tokens'] ?? 0),
                'cacheWrite' => 0,
                'estimated' => $u === null,
            ]
        );
    }

    public function listModels(): array
    {
        $resp = $this->send('GET', '/models', null, 20);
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

    protected function applyEffort(array &$body, string $effort): void
    {
        if ($effort === 'default' || empty($this->conn['supports_reasoning_effort'])) {
            return;
        }
        $body['reasoning_effort'] = in_array($effort, ['low', 'medium'], true) ? $effort : 'high';
    }

    protected function extraHeaders(): array
    {
        return [];
    }

    private function messages(LlmRequest $r): array
    {
        $system = $r->system . ($r->systemDynamic !== '' ? "\n\n" . $r->systemDynamic : '');
        $out = [['role' => 'system', 'content' => $system]];

        foreach ($r->messages as $m) {
            if ($m['role'] === 'assistant') {
                $text = '';
                $calls = [];
                foreach ($m['content'] as $b) {
                    if ($b['type'] === 'text') {
                        $text .= $b['text'];
                    } elseif ($b['type'] === 'tool_use') {
                        $calls[] = [
                            'id' => $b['id'],
                            'type' => 'function',
                            'function' => ['name' => $b['name'], 'arguments' => json_encode($b['input'] === [] ? new \stdClass() : $b['input'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                        ];
                    }
                }
                $msg = ['role' => 'assistant', 'content' => $text === '' ? null : $text];
                if ($calls !== []) {
                    $msg['tool_calls'] = $calls;
                }
                $out[] = $msg;
                continue;
            }

            $text = '';
            foreach ($m['content'] as $b) {
                if ($b['type'] === 'tool_result') {
                    $out[] = ['role' => 'tool', 'tool_call_id' => $b['tool_use_id'], 'content' => (string) $b['content']];
                } elseif ($b['type'] === 'text') {
                    $text .= ($text === '' ? '' : "\n") . $b['text'];
                }
            }
            if ($text !== '') {
                $out[] = ['role' => 'user', 'content' => $text];
            }
        }
        return $out;
    }

    protected function send(string $method, string $path, ?string $body, ?int $timeout = null): array
    {
        $headers = ['content-type' => 'application/json'];
        $key = (string) ($this->conn['api_key'] ?? '');
        if ($key !== '') {
            $headers['authorization'] = 'Bearer ' . $key;
        }
        $headers += $this->extraHeaders() + (array) ($this->conn['extra_headers'] ?? []);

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
