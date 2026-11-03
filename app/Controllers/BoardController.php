<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;

final class BoardController extends Controller
{
    public function show(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($id));
        $project = $this->app->projects->find($id);
        return $this->render('board/show', ['project' => $project]);
    }

    public function data(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($id));

        $permissions = [
            'edit' => $this->app->gate->canEditProject($id),
            'manage' => $this->app->gate->canManageProject($id),
        ];

        return $this->json($this->app->board->load($id, $permissions));
    }
}
