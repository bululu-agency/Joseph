<?php

declare(strict_types=1);

namespace Joseph\Auth;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * Authorization checks: role + project membership. The server check here
 * is the authority — views only hide controls as a convenience.
 */
final class Gate
{
    public function __construct(private Auth $auth, private Database $db)
    {
    }

    public function isAdmin(): bool
    {
        return $this->auth->isAdmin();
    }

    /**
     * admin | collaborator | viewer | null (not a member and not admin)
     */
    public function effectiveRole(int $projectId): ?string
    {
        $user = $this->auth->user();
        if ($user === null) {
            return null;
        }
        if ($user['role'] === Role::ADMIN) {
            return Role::ADMIN;
        }

        $member = $this->db->fetchOne(
            'SELECT role FROM ' . $this->db->table('project_members') . ' WHERE project_id = :p AND user_id = :u',
            ['p' => $projectId, 'u' => $user['id']]
        );

        if ($member === null) {
            return null;
        }

        return $member['role'] ?? $user['role'];
    }

    public function canViewProject(int $projectId): bool
    {
        return $this->effectiveRole($projectId) !== null;
    }

    public function canEditProject(int $projectId): bool
    {
        $role = $this->effectiveRole($projectId);
        return $role === Role::ADMIN || $role === Role::COLLABORATOR;
    }

    /**
     * Manage = project settings, members, columns config, webhooks: the
     * project owner or an admin.
     */
    public function canManageProject(int $projectId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        $user = $this->auth->user();
        if ($user === null) {
            return false;
        }
        $owner = $this->db->fetchColumn(
            'SELECT owner_id FROM ' . $this->db->table('projects') . ' WHERE id = :id',
            ['id' => $projectId]
        );
        return $owner !== false && (int) $owner === (int) $user['id'];
    }

    public function authorize(bool $condition, string $message = 'Forbidden'): void
    {
        if (!$condition) {
            throw new HttpException(403, $message);
        }
    }
}
