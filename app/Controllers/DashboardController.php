<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;

final class DashboardController extends Controller
{
    public function index(array $params): Response
    {
        $projects = $this->app->projects->listForUser($this->app->auth->user());
        return $this->render('dashboard/index', ['projects' => $projects]);
    }
}
