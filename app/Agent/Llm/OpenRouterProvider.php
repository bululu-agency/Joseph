<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

use Joseph\Services\HttpClient;

final class OpenRouterProvider extends OpenAiCompatibleProvider
{
    public function __construct(HttpClient $http, array $conn, private array $appInfo = [])
    {
        parent::__construct($http, $conn);
    }

    public function test(): array
    {
        $result = parent::test();
        if (!$result['ok']) {
            return $result;
        }
        try {
            $resp = $this->send('GET', '/auth/key', null, 20);
            $info = json_decode($resp['body'], true)['data'] ?? [];
            if (!empty($info['is_management_key'])) {
                return [
                    'ok' => false,
                    'error' => 'This is an OpenRouter management key, which cannot run chat requests. Create a regular API key at openrouter.ai/keys and use that instead.',
                    'models' => 0,
                ];
            }
        } catch (LlmException) {
            // /auth/key is informational; the model listing already succeeded
        }
        return $result;
    }

    protected function applyEffort(array &$body, string $effort): void
    {
        if ($effort === 'default') {
            return;
        }
        $body['reasoning'] = ['effort' => in_array($effort, ['low', 'medium'], true) ? $effort : 'high'];
    }

    protected function extraHeaders(): array
    {
        return [
            'HTTP-Referer' => (string) ($this->appInfo['url'] ?? ''),
            'X-Title' => (string) ($this->appInfo['name'] ?? 'Joseph'),
        ];
    }
}
