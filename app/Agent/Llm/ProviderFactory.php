<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

use Joseph\Services\HttpClient;

final class ProviderFactory
{
    public function __construct(private HttpClient $http, private array $appInfo)
    {
    }

    /** @param array $conn row from ConnectionRepository::withSecrets() */
    public function make(array $conn): LlmProvider
    {
        return match ($conn['provider']) {
            'anthropic' => new AnthropicProvider($this->http, $conn),
            'openrouter' => new OpenRouterProvider($this->http, $conn, $this->appInfo),
            default => new OpenAiCompatibleProvider($this->http, $conn),
        };
    }
}
