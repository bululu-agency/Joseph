<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;

final class RunRepository
{
    public const ACTIVE = ['queued', 'running', 'waiting_approval', 'retry_wait'];

    public function __construct(private Database $db)
    {
    }

    public function create(int $sessionId, int $userId, int $projectId, array $snapshot): int
    {
        $now = date('Y-m-d H:i:s');
        return $this->db->insert('agent_runs', [
            'session_id' => $sessionId,
            'user_id' => $userId,
            'project_id' => $projectId,
            'status' => 'queued',
            'phase' => 'waiting',
            'config_snapshot' => json_encode($snapshot),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('agent_runs') . ' WHERE id = :id', ['id' => $id]);
        return $row === null ? null : $this->decode($row);
    }

    public function activeForSession(int $sessionId): ?array
    {
        $in = "'" . implode("','", self::ACTIVE) . "'";
        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('agent_runs') . " WHERE session_id = :s AND status IN ({$in}) ORDER BY id DESC LIMIT 1",
            ['s' => $sessionId]
        );
        return $row === null ? null : $this->decode($row);
    }

    public function latestForSession(int $sessionId): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('agent_runs') . ' WHERE session_id = :s ORDER BY id DESC LIMIT 1',
            ['s' => $sessionId]
        );
        return $row === null ? null : $this->decode($row);
    }

    public function countActiveForUser(int $userId): int
    {
        $in = "'" . implode("','", self::ACTIVE) . "'";
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM ' . $this->db->table('agent_runs') . " WHERE user_id = :u AND status IN ({$in})",
            ['u' => $userId]
        );
    }

    public function claim(int $runId, string $worker, int $leaseSec): bool
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->query(
            'UPDATE ' . $this->db->table('agent_runs') . ' SET locked_by = :w, locked_until = :until, status = \'running\', '
            . 'heartbeat_at = :now, started_at = COALESCE(started_at, :now2), updated_at = :now3 '
            . 'WHERE id = :id AND ('
            . '(status IN (\'queued\',\'retry_wait\') AND (next_attempt_at IS NULL OR next_attempt_at <= :now4) AND (locked_until IS NULL OR locked_until < :now5)) '
            . 'OR (status = \'running\' AND locked_until < :now6))',
            [
                'w' => $worker, 'until' => date('Y-m-d H:i:s', time() + $leaseSec), 'now' => $now, 'now2' => $now,
                'now3' => $now, 'now4' => $now, 'now5' => $now, 'now6' => $now, 'id' => $runId,
            ]
        );
        return $stmt->rowCount() === 1;
    }

    public function claimNext(string $worker, int $leaseSec): ?array
    {
        $now = date('Y-m-d H:i:s');
        $ids = $this->db->fetchAll(
            'SELECT id FROM ' . $this->db->table('agent_runs') . ' WHERE '
            . '(status IN (\'queued\',\'retry_wait\') AND (next_attempt_at IS NULL OR next_attempt_at <= :n1) AND (locked_until IS NULL OR locked_until < :n2)) '
            . 'OR (status = \'running\' AND locked_until < :n3) ORDER BY created_at ASC LIMIT 5',
            ['n1' => $now, 'n2' => $now, 'n3' => $now]
        );
        foreach ($ids as $row) {
            if ($this->claim((int) $row['id'], $worker, $leaseSec)) {
                return $this->find((int) $row['id']);
            }
        }
        return null;
    }

    public function heartbeat(int $runId, string $worker, int $leaseSec): void
    {
        $this->db->update('agent_runs', [
            'locked_until' => date('Y-m-d H:i:s', time() + $leaseSec),
            'heartbeat_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id AND locked_by = :w', ['id' => $runId, 'w' => $worker]);
    }

    public function update(int $runId, array $fields): void
    {
        foreach (['error_meta'] as $jsonField) {
            if (isset($fields[$jsonField]) && is_array($fields[$jsonField])) {
                $fields[$jsonField] = json_encode($fields[$jsonField]);
            }
        }
        $fields['updated_at'] = date('Y-m-d H:i:s');
        $this->db->update('agent_runs', $fields, 'id = :id', ['id' => $runId]);
    }

    public function setPhase(int $runId, string $phase, ?string $detail = null): void
    {
        $this->update($runId, ['phase' => $phase, 'phase_detail' => $detail !== null ? mb_substr($detail, 0, 190) : null]);
    }

    /** Give the run back to the queue (budget spent, waiting for approval, retry). */
    public function release(int $runId, string $status, ?string $nextAttemptAt = null): void
    {
        $this->update($runId, [
            'status' => $status,
            'locked_by' => null,
            'locked_until' => null,
            'next_attempt_at' => $nextAttemptAt,
            'phase' => 'waiting',
            'phase_detail' => null,
        ]);
    }

    public function finish(int $runId, string $status, array $extra = []): void
    {
        $this->update($runId, $extra + [
            'status' => $status,
            'locked_by' => null,
            'locked_until' => null,
            'phase' => 'waiting',
            'phase_detail' => null,
            'finished_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function addTokens(int $runId, int $in, int $out): void
    {
        $this->db->query(
            'UPDATE ' . $this->db->table('agent_runs') . ' SET input_tokens = input_tokens + :i, output_tokens = output_tokens + :o WHERE id = :id',
            ['i' => $in, 'o' => $out, 'id' => $runId]
        );
    }

    private function decode(array $row): array
    {
        $row['config_snapshot'] = json_decode((string) $row['config_snapshot'], true) ?: [];
        $row['error_meta'] = $row['error_meta'] !== null ? (json_decode((string) $row['error_meta'], true) ?: []) : [];
        return $row;
    }
}
