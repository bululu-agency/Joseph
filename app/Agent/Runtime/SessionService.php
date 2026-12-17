<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Agent\Config\AgentConfigResolver;
use Joseph\Core\Database;
use Joseph\Core\HttpException;
use Joseph\Services\SettingsService;

final class SessionService
{
    private const MAX_MESSAGE_CHARS = 8000;

    public function __construct(
        private Database $db,
        private SettingsService $settings,
        private AgentConfigResolver $resolver,
        private RunRepository $runs,
        private MessageRepository $messages
    ) {
    }

    public function create(int $userId, int $projectId): array
    {
        $now = date('Y-m-d H:i:s');
        $id = $this->db->insert('agent_sessions', ['user_id' => $userId, 'project_id' => $projectId, 'created_at' => $now, 'updated_at' => $now]);
        return $this->find($id);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('agent_sessions') . ' WHERE id = :id', ['id' => $id]);
    }

    /** Sessions are private to their owner. */
    public function findOwned(int $id, int $userId): array
    {
        $session = $this->find($id);
        if ($session === null || (int) $session['user_id'] !== $userId) {
            throw new HttpException(404, 'Session not found');
        }
        return $session;
    }

    public function listFor(int $userId, int $projectId): array
    {
        return $this->db->fetchAll(
            'SELECT id, title, updated_at, created_at FROM ' . $this->db->table('agent_sessions')
            . ' WHERE user_id = :u AND project_id = :p AND is_archived = 0 ORDER BY updated_at DESC LIMIT 30',
            ['u' => $userId, 'p' => $projectId]
        );
    }

    public function latestFor(int $userId, int $projectId): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('agent_sessions') . ' WHERE user_id = :u AND project_id = :p AND is_archived = 0 ORDER BY updated_at DESC LIMIT 1',
            ['u' => $userId, 'p' => $projectId]
        );
    }

    public function archive(int $sessionId): void
    {
        $this->db->update('agent_sessions', ['is_archived' => 1], 'id = :id', ['id' => $sessionId]);
    }

    /** @return array the created run */
    public function postUserMessage(array $session, string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            throw new HttpException(422, 'Message is empty');
        }
        if (mb_strlen($text) > self::MAX_MESSAGE_CHARS) {
            throw new HttpException(422, 'Message is too long');
        }

        $projectId = (int) $session['project_id'];
        $userId = (int) $session['user_id'];
        $snapshot = $this->resolver->resolve($projectId);
        if (($reason = $this->resolver->unavailableReason($snapshot)) !== null) {
            throw new HttpException(409, 'Assistant unavailable: ' . $reason);
        }
        if ($this->runs->activeForSession((int) $session['id']) !== null) {
            throw new HttpException(409, 'A response is already in progress');
        }
        if ($this->runs->countActiveForUser($userId) >= (int) $this->settings->get('agent.max_active_runs_per_user', 3)) {
            throw new HttpException(429, 'Too many assistant requests in progress');
        }

        $recent = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('agent_runs') . ' WHERE user_id = :u AND created_at >= :since',
            ['u' => $userId, 'since' => date('Y-m-d H:i:s', time() - 60)]
        );
        if ($recent >= 10) {
            throw new HttpException(429, 'You are sending messages too quickly');
        }

        $msg = $this->messages->append((int) $session['id'], null, 'user', [['type' => 'text', 'text' => $text]]);
        if (($session['title'] ?? null) === null) {
            $this->db->update('agent_sessions', ['title' => mb_substr($text, 0, 60)], 'id = :id', ['id' => $session['id']]);
        }
        $runId = $this->runs->create((int) $session['id'], $userId, $projectId, $snapshot);
        $this->db->update('agent_messages', ['run_id' => $runId], 'id = :id', ['id' => $msg['id']]);
        return $this->runs->find($runId);
    }

    public function cancel(array $run): void
    {
        if (!in_array($run['status'], RunRepository::ACTIVE, true)) {
            return;
        }
        $fields = ['cancel_requested' => 1];
        if (in_array($run['status'], ['waiting_approval', 'retry_wait'], true)) {
            $fields += ['status' => 'queued', 'next_attempt_at' => null];
        }
        $this->runs->update((int) $run['id'], $fields);
    }

    public function decideApproval(array $run, int $callId, bool $approve, int $userId): void
    {
        $call = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('agent_tool_calls') . ' WHERE id = :id AND run_id = :r AND status = \'awaiting_approval\'',
            ['id' => $callId, 'r' => $run['id']]
        );
        if ($call === null) {
            throw new HttpException(404, 'No pending approval');
        }
        $fields = ['decided_by' => $userId, 'decided_at' => date('Y-m-d H:i:s')];
        $fields += $approve
            ? ['status' => 'pending']
            : ['status' => 'denied', 'result' => 'The user declined this action.', 'is_error' => 1, 'finished_at' => date('Y-m-d H:i:s')];
        $this->db->update('agent_tool_calls', $fields, 'id = :id', ['id' => $callId]);

        $remaining = (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('agent_tool_calls') . ' WHERE run_id = :r AND status = \'awaiting_approval\'',
            ['r' => $run['id']]
        );
        if ($remaining === 0 && $run['status'] === 'waiting_approval') {
            $this->runs->update((int) $run['id'], ['status' => 'queued', 'next_attempt_at' => null]);
        }
    }
}
