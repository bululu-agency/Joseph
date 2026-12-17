<?php

declare(strict_types=1);

namespace Joseph\Agent\Skills;

use Joseph\Agent\AgentContext;
use Joseph\Agent\Tools\AgentTool;

final class LoadSkillTool implements AgentTool
{
    public function __construct(private array $skills)
    {
    }

    public function name(): string { return 'load_skill'; }
    public function description(): string { return 'Load the full instructions of an available skill by slug.'; }
    public function mutates(): bool { return false; }
    public function destructive(): bool { return false; }
    public function source(): string { return 'skill'; }
    public function approvalMode(): string { return 'never'; }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['name' => ['type' => 'string', 'description' => 'Skill slug']],
            'required' => ['name'],
            'additionalProperties' => false,
        ];
    }

    public function execute(array $args, AgentContext $ctx): array
    {
        $slug = (string) ($args['name'] ?? '');
        foreach ($this->skills as $s) {
            if ($s['slug'] === $slug) {
                return ['text' => $s['instructions'], 'isError' => false];
            }
        }
        $known = implode(', ', array_column($this->skills, 'slug'));
        return ['text' => "Unknown skill \"{$slug}\". Available: {$known}", 'isError' => true];
    }
}
