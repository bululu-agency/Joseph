<?php

declare(strict_types=1);

namespace Joseph\Agent\Mcp;

use Joseph\Agent\AgentContext;
use Joseph\Agent\Tools\AgentTool;
use Joseph\Core\Logger;

/** Exposes cached remote MCP tools to the tool catalog; refresh failures never break a run. */
final class McpToolProvider
{
    public function __construct(private McpServerRepository $servers, private Logger $logger)
    {
    }

    /** @return AgentTool[] */
    public function toolsFor(AgentContext $ctx): array
    {
        $tools = [];
        foreach ($this->servers->forProject((int) $ctx->project['id']) as $server) {
            if ($this->servers->isCacheStale($server)) {
                $this->servers->refreshTools((int) $server['id']);
                $server = $this->servers->find((int) $server['id']) ?? $server;
            }
            $cache = $server['tools_cache'] !== null ? (json_decode((string) $server['tools_cache'], true) ?: []) : [];
            $enabled = $server['enabled_tools'] !== null ? json_decode((string) $server['enabled_tools'], true) : null;
            foreach ($cache as $tool) {
                if (is_array($enabled) && !in_array($tool['name'], $enabled, true)) {
                    continue;
                }
                $tools[] = new McpRemoteTool($server, $tool, $this->servers);
            }
            if ($cache === [] && $server['last_error'] !== null) {
                $this->logger->warning('MCP server unavailable, skipping', ['server' => $server['slug']]);
            }
        }
        return $tools;
    }
}
