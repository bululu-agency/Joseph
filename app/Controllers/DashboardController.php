<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;

final class DashboardController extends Controller
{
    public function index(array $params): Response
    {
        $user = $this->app->auth->user();
        $projects = $this->app->projects->listForUser($user);

        $summaries = [];
        $projectIds = [];
        foreach ($projects as $p) {
            if ((bool) $p['is_archived']) {
                continue;
            }
            $projectIds[] = (int) $p['id'];
            $columns = $this->app->columns->listForProject((int) $p['id']);
            $total = 0;
            $done = 0;
            $breakdown = [];
            foreach ($columns as $c) {
                $total += (int) $c['task_count'];
                if ((bool) $c['is_done']) {
                    $done += (int) $c['task_count'];
                }
                $breakdown[] = [
                    'name' => $c['name'],
                    'color' => $c['color'],
                    'count' => (int) $c['task_count'],
                ];
            }
            $summaries[] = [
                'id' => (int) $p['id'],
                'name' => $p['name'],
                'type' => $p['type'],
                'color' => $p['color'],
                'initial' => mb_strtoupper(mb_substr($p['name'], 0, 1)),
                'ownerInitials' => initials($user['name']),
                'ownerName' => $user['name'],
                'totalTasks' => $total,
                'donePercent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'breakdown' => $breakdown,
            ];
        }

        $openTasks = array_map(function (array $t) {
            return [
                'id' => (int) $t['id'],
                'title' => $t['title'],
                'priority' => $t['priority'],
                'projectId' => (int) $t['project_id'],
                'projectName' => $t['project_name'],
                'projectColor' => $t['project_color'],
                'columnId' => (int) $t['column_id'],
                'columnName' => $t['column_name'],
                'dueDate' => $t['due_date'],
                'assigneeId' => $t['assignee_id'] !== null ? (int) $t['assignee_id'] : null,
                'assigneeName' => $t['assignee_name'],
            ];
        }, $this->app->tasks->openForUser($projectIds, 8));

        return $this->render('dashboard/index', [
            'activeNav' => 'home',
            'summaries' => $summaries,
            'openTasks' => $openTasks,
            'userName' => $user['name'],
        ]);
    }

    public function more(array $params): Response
    {
        return $this->render('dashboard/more', ['activeNav' => 'more']);
    }
}
