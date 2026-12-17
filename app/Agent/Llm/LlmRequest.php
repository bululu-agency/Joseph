<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

/**
 * Messages use the canonical shape: ['role' => 'user'|'assistant'|'tool',
 * 'content' => block[], 'raw' => ?array (verbatim assistant content for replay)].
 */
final class LlmRequest
{
    public function __construct(
        public readonly string $model,
        public readonly string $system,
        public readonly string $systemDynamic,
        public readonly array $messages,
        public readonly array $tools,
        public readonly int $maxTokens,
        public readonly string $effort = 'default'
    ) {
    }

    public function withMaxTokens(int $maxTokens): self
    {
        return new self($this->model, $this->system, $this->systemDynamic, $this->messages, $this->tools, $maxTokens, $this->effort);
    }
}
