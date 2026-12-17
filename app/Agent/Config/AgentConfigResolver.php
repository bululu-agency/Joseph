<?php

declare(strict_types=1);

namespace Joseph\Agent\Config;

use Joseph\Services\SettingsService;

final class AgentConfigResolver
{
    private const DEFAULTS = [
        'effort' => 'medium',
        'max_output_tokens' => 16000,
        'max_steps' => 25,
        'approval_policy' => 'destructive',
    ];

    public function __construct(private AgentConfigRepository $configs, private SettingsService $settings)
    {
    }

    /**
     * Effective config for a project: global values, overridden by any non-null project value.
     * Contains no secrets, so it can be stored in agent_runs.config_snapshot.
     */
    public function resolve(int $projectId): array
    {
        $global = $this->configs->get(null) ?? [];
        $project = $this->configs->get($projectId) ?? [];

        $pick = static function (string $field) use ($global, $project) {
            return $project[$field] ?? $global[$field] ?? null;
        };

        $enabled = (bool) $this->settings->get('agent.enabled', false)
            && (bool) ($global['is_enabled'] ?? false)
            && ($project['is_enabled'] ?? 1) !== 0 && ($project['is_enabled'] ?? 1) !== '0';

        $prompt = trim(implode("\n\n", array_filter([
            trim((string) ($global['system_prompt'] ?? '')),
            trim((string) ($project['system_prompt'] ?? '')),
        ])));

        return [
            'enabled' => $enabled,
            'connection_id' => $pick('connection_id') !== null ? (int) $pick('connection_id') : null,
            'model' => (string) ($pick('model') ?? ''),
            'effort' => (string) ($pick('effort') ?? self::DEFAULTS['effort']),
            'max_output_tokens' => (int) ($pick('max_output_tokens') ?? self::DEFAULTS['max_output_tokens']),
            'max_steps' => (int) ($pick('max_steps') ?? self::DEFAULTS['max_steps']),
            'approval_policy' => (string) ($pick('approval_policy') ?? self::DEFAULTS['approval_policy']),
            'system_prompt' => $prompt,
            'tool_denylist' => array_values(array_unique(array_merge($global['tool_denylist'] ?? [], $project['tool_denylist'] ?? []))),
            'daily_user_token_limit' => (int) ($pick('daily_user_token_limit') ?? 0),
            'monthly_project_token_limit' => (int) ($pick('monthly_project_token_limit') ?? 0),
        ];
    }

    /** @return array{enabled:bool,reason:?string} */
    public function availability(int $projectId): array
    {
        $global = $this->configs->get(null);
        if (!(bool) $this->settings->get('agent.enabled', false) || !(bool) ($global['is_enabled'] ?? false)) {
            return ['enabled' => false, 'reason' => 'disabled_global'];
        }
        $project = $this->configs->get($projectId);
        if ($project !== null && $project['is_enabled'] !== null && (int) $project['is_enabled'] === 0) {
            return ['enabled' => false, 'reason' => 'disabled_project'];
        }
        $config = $this->resolve($projectId);
        if ($config['connection_id'] === null || $config['model'] === '') {
            return ['enabled' => false, 'reason' => 'not_configured'];
        }
        return ['enabled' => true, 'reason' => null];
    }

    /** Why the agent isn't usable for this project, or null when it is. */
    public function unavailableReason(array $config): ?string
    {
        if (!$config['enabled']) {
            return 'disabled';
        }
        if ($config['connection_id'] === null || $config['model'] === '') {
            return 'not_configured';
        }
        return null;
    }
}
