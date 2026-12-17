<?php

declare(strict_types=1);

namespace Joseph\Agent\Mcp;

use Joseph\Agent\AgentContext;
use Joseph\Agent\Tools\AgentTool;

final class McpRemoteTool implements AgentTool
{
    private string $exposed;

    public function __construct(private array $server, private array $tool, private McpServerRepository $servers)
    {
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $tool['name']);
        $name = 'mcp_' . $server['slug'] . '_' . $safe;
        if (strlen($name) > 64) {
            $name = substr($name, 0, 57) . '_' . substr(md5($tool['name']), 0, 6);
        }
        $this->exposed = $name;
    }

    public function name(): string { return $this->exposed; }
    public function description(): string { return '[' . $this->server['name'] . '] ' . $this->tool['description']; }

    public function inputSchema(): array
    {
        $schema = $this->tool['inputSchema'];
        return is_array($schema) && ($schema['type'] ?? null) === 'object' ? $schema : ['type' => 'object', 'properties' => new \stdClass()];
    }

    public function mutates(): bool { return ($this->tool['annotations']['readOnlyHint'] ?? false) !== true; }
    public function destructive(): bool { return ($this->tool['annotations']['destructiveHint'] ?? false) === true; }
    public function source(): string { return 'mcp'; }
    public function approvalMode(): string { return (string) $this->server['require_approval']; }

    public function execute(array $args, AgentContext $ctx): array
    {
        try {
            $result = $this->servers->client($this->server)->callTool($this->tool['name'], $args);
        } catch (McpClientException $e) {
            return ['text' => 'The external tool failed: ' . $e->getMessage(), 'isError' => true];
        }
        return $result;
    }
}
