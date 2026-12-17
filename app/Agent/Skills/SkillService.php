<?php

declare(strict_types=1);

namespace Joseph\Agent\Skills;

use Joseph\Agent\AgentContext;
use Joseph\Agent\Tools\AgentTool;
use Joseph\Services\HttpClient;

/** Turns skills into prompt text and tools for one project. */
final class SkillService
{
    public function __construct(private SkillRepository $skills, private HttpClient $http)
    {
    }

    public function promptBlock(int $projectId): string
    {
        $lines = [];
        $onDemand = [];
        foreach ($this->skills->forProject($projectId) as $s) {
            if ($s['activation'] === 'always') {
                $lines[] = "Skill \"{$s['name']}\":\n" . $s['instructions'];
            } else {
                $onDemand[] = "- {$s['slug']}: {$s['description']}";
            }
        }
        if ($onDemand !== []) {
            array_unshift($lines, "Available skills (call load_skill with the slug to read the full instructions before doing the task):\n" . implode("\n", $onDemand));
        }
        return implode("\n\n", $lines);
    }

    /** @return AgentTool[] */
    public function toolsFor(AgentContext $ctx): array
    {
        $projectId = (int) $ctx->project['id'];
        $skills = $this->skills->forProject($projectId);
        $tools = [];
        $hasOnDemand = false;

        foreach ($skills as $skill) {
            $hasOnDemand = $hasOnDemand || $skill['activation'] === 'on_demand';
            foreach ($this->skills->toPublicArray($skill)['http_tools'] as $def) {
                $tools[] = new SkillHttpTool($skill['slug'], $def, $this->http, fn () => $this->skills->secretFor($skill));
            }
        }
        if ($hasOnDemand) {
            array_unshift($tools, new LoadSkillTool($skills));
        }
        return $tools;
    }
}
