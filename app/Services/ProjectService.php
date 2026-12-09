<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Project creation (with default columns) and membership management.
 */
final class ProjectService
{
    public function __construct(private Database $db, private EventBus $events)
    {
    }

    public function create(int $ownerId, string $name, string $type, ?string $description, string $color, string $currency): array
    {
        $type = $type === 'crm' ? 'crm' : 'task';
        $slug = $this->uniqueSlug($name);
        $now = date('Y-m-d H:i:s');

        $projectId = $this->db->transaction(function () use ($ownerId, $name, $slug, $description, $type, $color, $currency, $now) {
            $projectId = $this->db->insert('projects', [
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'type' => $type,
                'currency' => $currency,
                'color' => $color,
                'is_archived' => 0,
                'owner_id' => $ownerId,
                'created_at' => $now,
            ]);

            $this->createDefaultColumns($projectId, $type);

            // Ensure membership queries are uniform even for admin owners.
            $this->db->insert('project_members', [
                'project_id' => $projectId,
                'user_id' => $ownerId,
                'role' => null,
                'added_by' => $ownerId,
                'created_at' => $now,
            ]);

            return $projectId;
        });

        $project = $this->find($projectId);
        $this->events->emit('project.created', ['project' => $project]);
        return $project;
    }

    public function find(int $id): array
    {
        $project = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('projects') . ' WHERE id = :id', ['id' => $id]);
        if ($project === null) {
            throw new HttpException(404, t('projects.not_found'));
        }
        return $project;
    }

    public function listForUser(array $user, bool $includeArchived = false): array
    {
        $isAdmin = $user['role'] === 'admin';
        $archivedClause = $includeArchived ? '' : ' AND p.is_archived = 0';

        if ($isAdmin) {
            return $this->db->fetchAll(
                'SELECT p.* FROM ' . $this->db->table('projects') . ' p WHERE 1=1' . $archivedClause . ' ORDER BY p.created_at DESC'
            );
        }

        return $this->db->fetchAll(
            'SELECT p.* FROM ' . $this->db->table('projects') . ' p '
            . 'JOIN ' . $this->db->table('project_members') . ' m ON m.project_id = p.id '
            . 'WHERE m.user_id = :uid' . $archivedClause . ' ORDER BY p.created_at DESC',
            ['uid' => $user['id']]
        );
    }

    /**
     * IDs of the projects this user may see, narrowed to the API token's
     * project restriction when one is given.
     *
     * @return list<int>
     */
    public function visibleIds(array $user, ?\Joseph\Mcp\McpContext $token = null): array
    {
        $ids = array_map(static fn ($p) => (int) $p['id'], $this->listForUser($user, true));
        if ($token !== null && $token->allowedProjectIds !== null) {
            $ids = array_values(array_intersect($ids, array_map('intval', $token->allowedProjectIds)));
        }
        return $ids;
    }

    public function update(int $id, array $fields): array
    {
        $allowed = array_intersect_key($fields, array_flip(['name', 'description', 'color', 'currency']));
        if ($allowed !== []) {
            $this->db->update('projects', $allowed, 'id = :id', ['id' => $id]);
        }
        $project = $this->find($id);
        if ($allowed !== []) {
            $this->events->emit('project.updated', ['project' => $project]);
        }
        return $project;
    }

    public function archive(int $id, bool $archived = true): void
    {
        $this->db->update('projects', ['is_archived' => $archived ? 1 : 0], 'id = :id', ['id' => $id]);
        $this->events->emit($archived ? 'project.archived' : 'project.unarchived', ['project' => $this->find($id)]);
    }

    public function delete(int $id): void
    {
        $project = $this->find($id);
        $this->db->delete('projects', 'id = :id', ['id' => $id]);
        $this->events->emit('project.deleted', ['project' => $project]);
    }

    public function members(int $projectId): array
    {
        return $this->db->fetchAll(
            'SELECT u.id, u.name, u.email, u.role AS global_role, m.role AS project_role '
            . 'FROM ' . $this->db->table('project_members') . ' m '
            . 'JOIN ' . $this->db->table('users') . ' u ON u.id = m.user_id '
            . 'WHERE m.project_id = :pid ORDER BY u.name ASC',
            ['pid' => $projectId]
        );
    }

    public function addMember(int $projectId, int $userId, ?string $role, int $addedBy): void
    {
        $exists = $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('project_members') . ' WHERE project_id = :p AND user_id = :u',
            ['p' => $projectId, 'u' => $userId]
        );
        if ((int) $exists > 0) {
            $this->db->update('project_members', ['role' => $role], 'project_id = :p AND user_id = :u', ['p' => $projectId, 'u' => $userId]);
            return;
        }
        $this->db->insert('project_members', [
            'project_id' => $projectId,
            'user_id' => $userId,
            'role' => $role,
            'added_by' => $addedBy,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function removeMember(int $projectId, int $userId): void
    {
        $this->db->delete('project_members', 'project_id = :p AND user_id = :u', ['p' => $projectId, 'u' => $userId]);
    }

    private function createDefaultColumns(int $projectId, string $type): void
    {
        $now = date('Y-m-d H:i:s');
        $columns = $type === 'crm'
            ? [
                ['name' => 'Lead', 'color' => '#9CA3AF', 'crm_stage' => 'open'],
                ['name' => 'Contacted', 'color' => '#3B82F6', 'crm_stage' => 'open'],
                ['name' => 'Proposal', 'color' => '#8B5CF6', 'crm_stage' => 'open'],
                ['name' => 'Negotiation', 'color' => '#F59E0B', 'crm_stage' => 'open'],
                ['name' => 'Won', 'color' => '#10B981', 'crm_stage' => 'won', 'is_done' => 1],
                ['name' => 'Lost', 'color' => '#EF4444', 'crm_stage' => 'lost'],
            ]
            : [
                ['name' => 'Backlog', 'color' => '#9CA3AF'],
                ['name' => 'To Do', 'color' => '#3B82F6'],
                ['name' => 'In Progress', 'color' => '#F59E0B'],
                ['name' => 'Done', 'color' => '#10B981', 'is_done' => 1],
            ];

        foreach ($columns as $position => $col) {
            $this->db->insert('columns', [
                'project_id' => $projectId,
                'name' => $col['name'],
                'color' => $col['color'],
                'position' => $position,
                'wip_limit' => null,
                'wip_mode' => 'soft',
                'is_done' => $col['is_done'] ?? 0,
                'crm_stage' => $col['crm_stage'] ?? 'open',
                'created_at' => $now,
            ]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        $base = $base !== '' ? $base : 'project';
        $slug = $base;
        $i = 2;
        while ($this->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->db->table('projects') . ' WHERE slug = :s', ['s' => $slug]) > 0) {
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }
}
