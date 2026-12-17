<?php

declare(strict_types=1);

namespace Joseph\Agent\Tools;

use Joseph\Agent\AgentContext;
use Joseph\Mcp\Tool;
use Joseph\Mcp\ToolRegistry;

final class InternalToolAdapter implements AgentTool
{
    public function __construct(private Tool $tool, private ToolRegistry $registry)
    {
    }

    public function name(): string { return $this->tool->name(); }
    public function description(): string { return $this->tool->description(); }
    public function inputSchema(): array { return $this->tool->inputSchema(); }
    public function mutates(): bool { return $this->tool->mutates(); }
    public function destructive(): bool { return $this->tool->destructive(); }
    public function source(): string { return 'internal'; }
    public function approvalMode(): string { return 'never'; }

    public function execute(array $args, AgentContext $ctx): array
    {
        $errors = $this->registry->validateArgs($this->tool, $args);
        if ($errors !== []) {
            return ['text' => 'Invalid arguments: ' . implode('; ', $errors), 'isError' => true];
        }
        $result = $this->tool->handle($args, $ctx->mcp);
        $text = $result['text'];
        if (!empty($result['data'])) {
            $text .= "\n" . json_encode($result['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        }
        return ['text' => $text, 'isError' => false];
    }
}
