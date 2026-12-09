<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Auth\Role;
use Joseph\Core\HttpException;
use Joseph\Core\Response;
use Joseph\Core\Session;
use Joseph\Core\Validator;

final class ProjectController extends Controller
{
    public function index(array $params): Response
    {
        $user = $this->app->auth->user();
        $projects = $this->app->projects->listForUser($user, true);

        $rows = array_map(function (array $p) {
            $columns = $this->app->columns->listForProject((int) $p['id']);
            $taskCount = array_sum(array_column($columns, 'task_count'));
            $memberCount = count($this->app->projects->members((int) $p['id']));

            return [
                'id' => (int) $p['id'],
                'name' => $p['name'],
                'description' => $p['description'],
                'type' => $p['type'],
                'color' => $p['color'],
                'isArchived' => (bool) $p['is_archived'],
                'initial' => mb_strtoupper(mb_substr($p['name'], 0, 1)),
                'taskCount' => $taskCount,
                'memberCount' => $memberCount,
                'canManage' => $this->app->gate->canManageProject((int) $p['id']),
            ];
        }, $projects);

        return $this->render('projects/index', [
            'activeNav' => 'projects',
            'rows' => $rows,
            'canCreate' => \Joseph\Auth\Role::atLeast($user['role'], Role::COLLABORATOR),
        ]);
    }

    public function create(array $params): Response
    {
        $this->app->gate->authorize(\Joseph\Auth\Role::atLeast($this->app->auth->user()['role'], Role::COLLABORATOR));
        return $this->render('projects/create', [
            'activeNav' => 'projects',
            'old' => Session::get('_old', []),
        ]);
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
            Session::set('_old', $this->request->all());
            Session::flash('error', implode(' ', $v->errors()));
            return $this->redirectTo('/projects/create');
        }
        Session::remove('_old');

        $data = $v->validated();
        $project = $this->app->projects->create(
            $this->userId(),
            $data['name'],
            $data['type'],
            $data['description'] ?? null,
            $data['color'] ?? '#3B82F6',
            $data['currency'] ?? 'USD'
        );

        return $this->redirectTo('/projects/' . $project['id']);
    }

    public function edit(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $project = $this->app->projects->find($id);
        return $this->render('projects/edit', ['project' => $project]);
    }

    public function update(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));

        $v = Validator::make($this->request->all(), [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'color' => 'nullable|hex_color',
            'currency' => 'nullable|string|max:3',
        ]);

        if ($v->fails()) {
            Session::flash('error', implode(' ', $v->errors()));
            return $this->redirectTo('/projects/' . $id . '/edit');
        }

        $this->app->projects->update($id, $v->validated());
        Session::flash('success', t('projects.updated'));
        return $this->redirectTo('/projects/' . $id . '/edit');
    }

    public function archive(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $this->app->projects->archive($id, !$this->request->post('unarchive'));
        return $this->redirectTo('/projects');
    }

    public function destroy(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $this->app->projects->delete($id);
        Session::flash('success', t('projects.deleted'));
        return $this->redirectTo('/projects');
    }

    public function members(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $project = $this->app->projects->find($id);
        $members = $this->app->projects->members($id);
        $allUsers = $this->app->db->fetchAll('SELECT id, name, email, role FROM ' . $this->app->db->table('users') . ' WHERE is_active = 1 ORDER BY name');
        return $this->render('projects/members', ['project' => $project, 'members' => $members, 'allUsers' => $allUsers]);
    }

    public function addMember(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));

        $userId = (int) $this->request->post('user_id');
        $role = $this->request->post('role') ?: null;
        if ($role !== null && !in_array($role, ['collaborator', 'viewer'], true)) {
            $role = null;
        }

        $this->app->projects->addMember($id, $userId, $role, $this->userId());
        Session::flash('success', t('projects.member_added'));
        return $this->redirectTo('/projects/' . $id . '/members');
    }

    public function removeMember(array $params): Response
    {
        $id = (int) $params['id'];
        $userId = (int) $params['userId'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $this->app->projects->removeMember($id, $userId);
        return $this->redirectTo('/projects/' . $id . '/members');
    }
}
