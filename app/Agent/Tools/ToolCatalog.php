<?php

declare(strict_types=1);

namespace Joseph\Agent\Tools;

use Joseph\Agent\AgentContext;
use Joseph\App;
use Joseph\Mcp\ToolRegistry;

/**
 * The per-run tool list: internal tools filtered by role, project type and denylist.
 * Skill and remote MCP tools are appended through addProvider().
 */
final class ToolCatalog
{
    /** @var AgentTool[] keyed by exposed name */
    private array $tools = [];

    /** @param callable(AgentContext, array): AgentTool[] $providers */
    public function __construct(private App $app, private array $providers = [])
    {
    }

    public function addProvider(callable $provider): void
    {
        $this->providers[] = $provider;
    }

    public function build(AgentContext $ctx, array $snapshot): self
    {
        $this->tools = [];
        $registry = new ToolRegistry($this->app);
        $deny = (array) ($snapshot['tool_denylist'] ?? []);

        foreach ($registry->allTools() as $tool) {
            if (!$tool->agentEnabled() || in_array($tool->name(), $deny, true)) {
                continue;
            }
            if (($tool->mutates() && !$ctx->canWrite()) || !$ctx->mcp->hasScope($tool->requiredScope()) || !in_array($ctx->projectType(), $tool->projectTypes(), true)) {
                continue;
            }
            $this->tools[$tool->name()] = new InternalToolAdapter($tool, $registry);
        }

        foreach ($this->providers as $provider) {
            foreach ($provider($ctx, $snapshot) as $tool) {
                if (!in_array($tool->name(), $deny, true) && ($ctx->canWrite() || !$tool->mutates())) {
                    $this->tools[$tool->name()] = $tool;
                }
            }
        }
        return $this;
    }

    public function find(string $name): ?AgentTool
    {
        return $this->tools[$name] ?? null;
    }

    /** @return array[] canonical tool definitions for the LLM */
    public function definitions(): array
    {
        $out = [];
        foreach ($this->tools as $tool) {
            $schema = $tool->inputSchema();
            if (($schema['properties'] ?? []) === []) {
                $schema['properties'] = new \stdClass();
            }
            $out[] = ['name' => $tool->name(), 'description' => $tool->description(), 'input_schema' => $schema];
        }
        return $out;
    }
}
