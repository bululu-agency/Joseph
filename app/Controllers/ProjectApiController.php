<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Auth\Role;
use Joseph\Core\HttpException;
use Joseph\Core\Response;
use Joseph\Core\Validator;

/**
 * JSON endpoints for projects, members and the caller's identity. The UI
 * itself uses form posts for these; the token API (and the OpenAPI spec)
 * need them as JSON.
 */
final class ProjectApiController extends Controller
{
    public function me(array $params): Response
    {
        $user = $this->app->auth->user();
        $token = $this->app->apiContext;

        return $this->json([
            'user' => [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ],
            'token' => $token === null ? null : [
                'scopes' => $token->scopes,
                'project_ids' => $token->allowedProjectIds,
            ],
        ]);
    }

    public function index(array $params): Response
    {
        $user = $this->app->auth->user();
        $visible = array_flip($this->app->projects->visibleIds($user, $this->app->apiContext));
        $type = $this->request->get('type');
        $includeArchived = filter_var($this->request->get('include_archived', false), FILTER_VALIDATE_BOOLEAN);

        $projects = array_filter(
            $this->app->projects->listForUser($user, $includeArchived),
            static fn ($p) => isset($visible[(int) $p['id']]) && ($type === null || $p['type'] === $type)
        );

        return $this->json(['projects' => array_values(array_map($this->format(...), $projects))]);
    }

    public function show(array $params): Response
    {
        $id = (int) $params['id'];
        $project = $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canViewProject($id));

        $data = $this->format($project);
        $data['columns'] = array_map(static fn ($c) => [
            'id' => (int) $c['id'],
            'name' => $c['name'],
            'color' => $c['color'],
            'position' => (int) $c['position'],
            'wip_limit' => $c['wip_limit'] !== null ? (int) $c['wip_limit'] : null,
            'wip_mode' => $c['wip_mode'],
            'is_done' => (bool) $c['is_done'],
            'crm_stage' => $c['crm_stage'],
            'task_count' => (int) ($c['task_count'] ?? 0),
        ], $this->app->columns->listForProject($id));
        $data['can_edit'] = $this->app->gate->canEditProject($id);
        $data['can_manage'] = $this->app->gate->canManageProject($id);

        return $this->json(['project' => $data]);
    }

    public function store(array $params): Response
    {
        $this->app->gate->authorize(Role::atLeast($this->app->auth->user()['role'], Role::COLLABORATOR));

        $v = Validator::make($this->request->all(), [
            'name' => 'required|string|max:150',
            'type' => 'required|in:task,crm',
            'description' => 'nullable|string',
            'color' => 'nullable|hex_color',
            'currency' => 'nullable|string|max:3',
        ]);
        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $d = $v->validated();
        $project = $this->app->projects->create(
            $this->userId(),
            $d['name'],
            $d['type'],
            $d['description'] ?? null,
            $d['color'] ?? '#3B82F6',
            $d['currency'] ?? 'USD'
        );
        return $this->json(['project' => $this->format($project)], 201);
    }

    public function update(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canManageProject($id));

        $v = Validator::make($this->request->all(), [
            'name' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'color' => 'nullable|hex_color',
            'currency' => 'nullable|string|max:3',
        ]);
        if ($v->fails()) {
            return $this->jsonError(t('validation.failed'), 422, $v->errors());
        }

        $fields = array_filter($v->validated(), static fn ($x) => $x !== null);
        return $this->json(['project' => $this->format($this->app->projects->update($id, $fields))]);
    }

    public function archive(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canManageProject($id));

        $archived = filter_var($this->request->input('archived', true), FILTER_VALIDATE_BOOLEAN);
        $this->app->projects->archive($id, $archived);
        return $this->json(['project' => $this->format($this->app->projects->find($id))]);
    }

    public function destroy(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $this->app->projects->delete($id);
        return $this->json(['deleted' => true]);
    }

    public function members(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canViewProject($id));
        return $this->json(['members' => $this->app->projects->members($id)]);
    }

    public function addMember(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canManageProject($id));

        $userId = (int) $this->request->input('user_id');
        $role = $this->request->input('role');
        if ($role !== null && !in_array($role, ['collaborator', 'viewer'], true)) {
            return $this->jsonError(t('projects.role_invalid'), 422);
        }
        $exists = $this->app->db->fetchColumn(
            'SELECT id FROM ' . $this->app->db->table('users') . ' WHERE id = :id AND is_active = 1',
            ['id' => $userId]
        );
        if ($exists === false) {
            throw new HttpException(422, t('users.unknown_or_inactive'));
        }

        $this->app->projects->addMember($id, $userId, $role, $this->userId());
        return $this->json(['members' => $this->app->projects->members($id)], 201);
    }

    public function removeMember(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $this->app->projects->removeMember($id, (int) $params['userId']);
        return $this->json(['members' => $this->app->projects->members($id)]);
    }

    public function labels(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->projects->find($id);
        $this->app->gate->authorize($this->app->gate->canViewProject($id));
        $labels = $this->app->db->fetchAll(
            'SELECT id, name, color FROM ' . $this->app->db->table('labels') . ' WHERE project_id = :p ORDER BY name',
            ['p' => $id]
        );
        return $this->json(['labels' => $labels]);
    }

    private function format(array $p): array
    {
        return [
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'description' => $p['description'],
            'type' => $p['type'],
            'color' => $p['color'],
            'currency' => $p['currency'] ?? null,
            'is_archived' => (bool) $p['is_archived'],
            'owner_id' => (int) $p['owner_id'],
            'created_at' => $p['created_at'],
        ];
    }
}
