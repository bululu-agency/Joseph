<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;
use Joseph\Core\I18n;

final class RunNotifier
{
    public function __construct(private Database $db, private RunRepository $runs)
    {
    }

    public function finished(array $run, string $status): void
    {
        if ($status === 'cancelled') {
            return;
        }
        $user = $this->db->fetchOne('SELECT locale FROM ' . $this->db->table('users') . ' WHERE id = :id', ['id' => $run['user_id']]);
        $locale = (string) ($user['locale'] ?? '') ?: I18n::DEFAULT;
        $key = $status === 'completed' ? 'agent.notify_completed' : 'agent.notify_failed';
        $text = (string) I18n::with($locale, static fn (): string => t($key));

        $this->db->insert('notifications', [
            'user_id' => (int) $run['user_id'],
            'type' => $status === 'completed' ? 'agent.run_completed' : 'agent.run_failed',
            'task_id' => null,
            'project_id' => (int) $run['project_id'],
            'message' => $text,
            'is_read' => 0,
            'email_status' => 'skipped',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->runs->update((int) $run['id'], ['notified_at' => date('Y-m-d H:i:s')]);
    }
}
