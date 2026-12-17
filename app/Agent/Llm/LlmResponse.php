<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

final class LlmResponse
{
    /**
     * @param array $blocks canonical text / tool_use blocks
     * @param ?array $rawAssistantContent verbatim provider content (Anthropic thinking replay)
     * @param string $stopReason end|tool_use|max_tokens|refusal
     * @param array{in:int,out:int,cacheRead:int,cacheWrite:int,estimated:bool} $usage
     */
    public function __construct(
        public readonly array $blocks,
        public readonly ?array $rawAssistantContent,
        public readonly string $stopReason,
        public readonly array $usage
    ) {
    }

    public function text(): string
    {
        $out = '';
        foreach ($this->blocks as $b) {
            if (($b['type'] ?? '') === 'text') {
                $out .= $b['text'];
            }
        }
        return $out;
    }

    public function toolUses(): array
    {
        return array_values(array_filter($this->blocks, static fn (array $b) => ($b['type'] ?? '') === 'tool_use'));
    }
}
