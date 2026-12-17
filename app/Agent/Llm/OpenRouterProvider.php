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
