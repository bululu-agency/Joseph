<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;

/** Builds the display payload shared by the polling and SSE endpoints. */
final class EventsBuilder
{
    public function __construct(private Database $db, private MessageRepository $messages, private RunRepository $runs)
    {
    }

    public function build(array $session, int $after): array
    {
        $sessionId = (int) $session['id'];
        $rows = $this->messages->since($sessionId, $after);
        $run = $this->runs->latestForSession($sessionId);

        $out = [];
        $lastSeq = $after;
        foreach ($rows as $row) {
            $lastSeq = max($lastSeq, (int) $row['seq']);
            $m = $this->render($row);
            if ($m !== null) {
                $out[] = $m;
            }
        }

        $active = $run !== null && in_array($run['status'], RunRepository::ACTIVE, true);
        return [
            'messages' => $out,
            'run' => $run === null ? null : $this->publicRun($run),
            'pendingApprovals' => $run !== null ? $this->approvals((int) $run['id']) : [],
            'mutations' => (int) $this->db->fetchColumn(
                'SELECT COUNT(*) FROM ' . $this->db->table('agent_tool_calls') . ' c JOIN ' . $this->db->table('agent_runs') . ' r ON r.id = c.run_id '
                . 'WHERE r.session_id = :s AND c.mutates = 1 AND c.status = \'succeeded\'',
                ['s' => $sessionId]
            ),
            'lastSeq' => $lastSeq,
            'pollAfterMs' => $active ? 1000 : 0,
        ];
    }

    private function render(array $row): ?array
    {
        if (!empty($row['meta']['hidden']) || !in_array($row['role'], ['user', 'assistant'], true) || !is_array($row['content'])) {
            return null;
        }
        $text = '';
        $uses = [];
        foreach ($row['content'] as $b) {
            if (($b['type'] ?? '') === 'text') {
                $text .= $b['text'];
            } elseif (($b['type'] ?? '') === 'tool_use') {
                $uses[$b['id']] = $b;
            }
        }

        $tools = [];
        if ($uses !== []) {
            $calls = $this->db->fetchAll(
                'SELECT id, provider_call_id, tool_name, status, is_error, arguments, result FROM ' . $this->db->table('agent_tool_calls') . ' WHERE message_id = :m ORDER BY id',
                ['m' => $row['id']]
            );
            foreach ($calls as $c) {
                $tools[] = [
                    'id' => (int) $c['id'],
                    'name' => $c['tool_name'],
                    'status' => $c['status'],
                    'is_error' => (bool) $c['is_error'],
                    'summary' => $this->summarize((string) $c['arguments']),
                ];
            }
        }
        if ($text === '' && $tools === []) {
            return null;
        }
        return ['seq' => (int) $row['seq'], 'role' => $row['role'], 'text' => $text, 'tools' => $tools, 'created_at' => $row['created_at']];
    }

    /** Tool statuses change after a message is first delivered, so the client re-requests them by id. */
    public function toolStatuses(int $sessionId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT c.id, c.status, c.is_error FROM ' . $this->db->table('agent_tool_calls') . ' c JOIN ' . $this->db->table('agent_runs') . ' r ON r.id = c.run_id '
            . 'WHERE r.session_id = :s ORDER BY c.id DESC LIMIT 100',
            ['s' => $sessionId]
        );
        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = ['status' => $r['status'], 'is_error' => (bool) $r['is_error']];
        }
        return $map;
    }

    private function approvals(int $runId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, tool_name, arguments FROM ' . $this->db->table('agent_tool_calls') . ' WHERE run_id = :r AND status = \'awaiting_approval\' ORDER BY id',
            ['r' => $runId]
        );
        return array_map(fn (array $r) => ['tool_call_id' => (int) $r['id'], 'tool_name' => $r['tool_name'], 'arguments_summary' => $this->summarize((string) $r['arguments'])], $rows);
    }

    private function summarize(string $json): string
    {
        $args = json_decode($json, true);
        if (!is_array($args) || $args === []) {
            return '';
        }
        $parts = [];
        foreach ($args as $k => $v) {
            $parts[] = $k . '=' . (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE));
        }
        return mb_substr(implode(', ', $parts), 0, 160);
    }

    private function publicRun(array $run): array
    {
        return [
            'id' => (int) $run['id'],
            'status' => $run['status'],
            'phase' => $run['phase'],
            'phase_detail' => $run['phase_detail'],
            'notice' => $run['notice'],
            'error_code' => $run['error_code'],
            'error_message' => $run['error_message'],
            'error_meta' => $run['error_meta'] ?: null,
            'next_attempt_at' => $run['next_attempt_at'],
            'step_count' => (int) $run['step_count'],
            'started_at' => $run['started_at'],
            'finished_at' => $run['finished_at'],
        ];
    }
}
