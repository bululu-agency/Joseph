<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\App;
use Joseph\Core\Database;
use Joseph\Core\Logger;
use Joseph\Core\View;

/**
 * In-app notifications and the matching emails. Email sending is deferred
 * until after the HTTP response is sent (see App::defer).
 */
final class NotificationService
{
    public function __construct(
        private Database $db,
        private SettingsService $settings,
        private Mailer $mailer,
        private View $view,
        private Logger $logger,
        private App $app
    ) {
    }

    public function onTaskAssigned(string $event, array $payload): void
    {
        $task = $payload['task'];
        $assigneeId = $task['assignee_id'] ?? null;
        $actorId = $payload['actor']['id'] ?? null;

        if ($assigneeId === null) {
            return;
        }

        $this->notify(
            (int) $assigneeId,
            $actorId,
            'task.assigned',
            (int) $task['id'],
            (int) $payload['project']['id'],
            sprintf('%s assigned you to "%s"', $payload['actor']['name'] ?? 'Someone', $task['title']),
            'task-assigned',
            [
                'actor_name' => $payload['actor']['name'] ?? 'Someone',
                'task_title' => $task['title'],
                'project_name' => $payload['project']['name'] ?? '',
                'column_name' => $payload['column']['name'] ?? '',
                'due_date' => $task['due_date'] ?? null,
                'task_url' => $this->taskUrl((int) $payload['project']['id'], (int) $task['id']),
            ],
            'notifications.task_assigned'
        );
    }

    public function onTaskMoved(string $event, array $payload): void
    {
        $task = $payload['task'];
        $actorId = $payload['actor']['id'] ?? null;
        $recipients = array_unique(array_filter([$task['assignee_id'] ?? null, $task['creator_id'] ?? null]));

        foreach ($recipients as $userId) {
            $this->notify(
                (int) $userId,
                $actorId,
                'task.moved',
                (int) $task['id'],
                (int) $payload['project']['id'],
                sprintf('"%s" moved to %s', $task['title'], $payload['to_column']['name'] ?? ''),
                'task-moved',
                [
                    'actor_name' => $payload['actor']['name'] ?? 'Someone',
                    'task_title' => $task['title'],
                    'project_name' => $payload['project']['name'] ?? '',
                    'from_column' => $payload['from_column']['name'] ?? '',
                    'to_column' => $payload['to_column']['name'] ?? '',
                    'task_url' => $this->taskUrl((int) $payload['project']['id'], (int) $task['id']),
                ],
                'notifications.task_moved'
            );
        }
    }

    public function onCommentAdded(string $event, array $payload): void
    {
        $task = $payload['task'];
        $actorId = $payload['actor']['id'] ?? null;
        $recipients = array_unique(array_filter([$task['assignee_id'] ?? null, $task['creator_id'] ?? null]));

        foreach ($recipients as $userId) {
            $this->notify(
                (int) $userId,
                $actorId,
                'comment.added',
                (int) $task['id'],
                (int) $payload['project']['id'],
                sprintf('%s commented on "%s"', $payload['actor']['name'] ?? 'Someone', $task['title']),
                'comment-added',
                [
                    'actor_name' => $payload['actor']['name'] ?? 'Someone',
                    'task_title' => $task['title'],
                    'comment_excerpt' => mb_substr((string) ($payload['comment']['body'] ?? ''), 0, 200),
                    'task_url' => $this->taskUrl((int) $payload['project']['id'], (int) $task['id']),
                ],
                'notifications.comment_added'
            );
        }
    }

    private function notify(
        int $userId,
        ?int $actorId,
        string $type,
        int $taskId,
        int $projectId,
        string $message,
        string $emailView,
        array $emailVars,
        string $toggleKey
    ): void {
        if ($actorId !== null && $actorId === $userId) {
            return;
        }

        $user = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('users') . ' WHERE id = :id', ['id' => $userId]);
        if ($user === null) {
            return;
        }

        $emailEnabled = (bool) $this->settings->get($toggleKey, true) && (bool) $user['notify_email'] && $this->mailer->isConfigured();

        $notificationId = $this->db->insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'task_id' => $taskId,
            'project_id' => $projectId,
            'message' => $message,
            'is_read' => 0,
            'email_status' => $emailEnabled ? 'pending' : 'skipped',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (!$emailEnabled) {
            return;
        }

        $this->app->defer(function () use ($notificationId, $user, $emailView, $emailVars, $message) {
            $html = $this->view->partial('emails/' . $emailView, $emailVars + ['name' => $user['name']]);
            $subject = '[Joseph] ' . $message;
            $sent = $this->mailer->send($user['email'], $user['name'], $subject, $html, $message);
            $this->db->update(
                'notifications',
                ['email_status' => $sent ? 'sent' : 'failed'],
                'id = :id',
                ['id' => $notificationId]
            );
        });
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('notifications') . ' WHERE user_id = :u AND is_read = 0',
            ['u' => $userId]
        );
    }

    public function recent(int $userId, int $limit = 20): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('notifications') . ' WHERE user_id = :u ORDER BY created_at DESC LIMIT ' . $limit,
            ['u' => $userId]
        );
    }

    public function markAllRead(int $userId): void
    {
        $this->db->update('notifications', ['is_read' => 1], 'user_id = :u', ['u' => $userId]);
    }

    private function taskUrl(int $projectId, int $taskId): string
    {
        return url('/projects/' . $projectId . '?task=' . $taskId);
    }
}
