<?php

declare(strict_types=1);

namespace Joseph\Mcp\Tools;

use Joseph\Mcp\McpContext;
use Joseph\Mcp\Tool;

final class GetPipelineMetrics extends Tool
{
    public function name(): string { return 'get_pipeline_metrics'; }
    public function description(): string { return 'Get CRM pipeline metrics for a project: open value, weighted value, win rate, and overdue follow-ups.'; }
    public function requiredScope(): string { return 'crm'; }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['project_id' => ['type' => 'integer']], 'required' => ['project_id'], 'additionalProperties' => false];
    }

    public function handle(array $args, McpContext $ctx): array
    {
        $projectId = (int) $args['project_id'];
        $this->requireProjectAccess($ctx, $projectId);
        $metrics = $this->app->crm->pipelineMetrics($projectId);
        return $this->textResult(
            sprintf('%d open deal(s) worth %s %s, win rate %s.', $metrics['open_deals'], $metrics['currency'], $metrics['open_value'], $metrics['win_rate_30d'] ?? 'n/a'),
            $metrics
        );
    }
}
