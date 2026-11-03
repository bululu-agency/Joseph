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
        $permissions = [
            'edit' => $this->app->gate->canEditProject($id),
            'manage' => $this->app->gate->canManageProject($id),
        ];
        $board = $this->app->board->load($id, $permissions);

        return $this->render('board/show', [
            'board' => $board,
            'activeNav' => 'projects',
            'activeProjectId' => $id,
            'mainBoardLayout' => true,
        ]);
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
