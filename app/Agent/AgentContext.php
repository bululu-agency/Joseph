<?php

declare(strict_types=1);

namespace Joseph\Agent;

use Joseph\App;
use Joseph\Auth\Role;
use Joseph\Mcp\McpContext;

/**
 * The identity a run executes as: the session user, scoped to one project.
 * Rebuilt on every worker tick so a disabled user or revoked membership stops the agent.
 */
final class AgentContext
{
    private function __construct(
        public readonly array $user,
        public readonly array $project,
        public readonly string $role,
        public readonly McpContext $mcp,
        public readonly int $runId
    ) {
    }

    public static function forRun(App $app, array $run): ?self
    {
        $user = $app->db->fetchOne(
            'SELECT * FROM ' . $app->db->table('users') . ' WHERE id = :id AND is_active = 1',
            ['id' => $run['user_id']]
        );
        if ($user === null) {
            return null;
        }
        $app->auth->setUser($user);

        $role = $app->gate->effectiveRole((int) $run['project_id']);
        if ($role === null) {
            return null;
        }
        $project = $app->db->fetchOne('SELECT * FROM ' . $app->db->table('projects') . ' WHERE id = :id', ['id' => $run['project_id']]);
        if ($project === null) {
            return null;
        }

        $scopes = $role === Role::VIEWER ? ['read', 'crm'] : ['read', 'write', 'crm'];
        return new self($user, $project, $role, McpContext::forAgent($user, (int) $project['id'], $scopes, (int) $run['id']), (int) $run['id']);
    }

    public function canWrite(): bool
    {
        return $this->role !== Role::VIEWER;
    }

    public function projectType(): string
    {
        return (string) ($this->project['type'] ?? 'task');
    }
}
