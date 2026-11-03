<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;

final class NotificationController extends Controller
{
    public function index(array $params): Response
    {
        $notifications = $this->app->notifications->recent($this->userId(), 50);
        return $this->render('notifications/index', ['notifications' => $notifications]);
    }

    public function readAll(array $params): Response
    {
        $this->app->notifications->markAllRead($this->userId());
        return $this->back();
    }

    public function unreadCount(array $params): Response
    {
        return $this->json(['count' => $this->app->notifications->unreadCount($this->userId())]);
    }
}
