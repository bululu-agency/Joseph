<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;

final class MessageRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array{id:int,seq:int} */
    public function append(int $sessionId, ?int $runId, string $role, array|string $content, ?array $providerRaw = null, ?string $model = null, ?array $meta = null): array
    {
        return $this->db->transaction(function () use ($sessionId, $runId, $role, $content, $providerRaw, $model, $meta) {
            $last = (int) $this->db->fetchColumn(
                'SELECT last_seq FROM ' . $this->db->table('agent_sessions') . ' WHERE id = :id FOR UPDATE',
                ['id' => $sessionId]
            );
            $seq = $last + 1;
            $id = $this->db->insert('agent_messages', [
                'session_id' => $sessionId,
                'run_id' => $runId,
                'seq' => $seq,
                'role' => $role,
                'content' => is_string($content) ? $content : json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                'provider_raw' => $providerRaw === null ? null : json_encode($providerRaw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                'model' => $model,
                'meta' => $meta === null ? null : json_encode($meta),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->update('agent_sessions', ['last_seq' => $seq, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $sessionId]);
            return ['id' => $id, 'seq' => $seq];
        });
    }

    public function since(int $sessionId, int $afterSeq, int $limit = 200): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('agent_messages') . ' WHERE session_id = :s AND seq > :a ORDER BY seq ASC LIMIT ' . (int) $limit,
            ['s' => $sessionId, 'a' => $afterSeq]
        );
        return array_map([$this, 'decode'], $rows);
    }

    public function last(int $sessionId): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('agent_messages') . ' WHERE session_id = :s ORDER BY seq DESC LIMIT 1',
            ['s' => $sessionId]
        );
        return $row === null ? null : $this->decode($row);
    }

    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('agent_messages') . ' WHERE id = :id', ['id' => $id]);
        return $row === null ? null : $this->decode($row);
    }

    /** Messages from the latest rollover summary (inclusive) onward. */
    public function sinceRollover(int $sessionId): array
    {
        $all = $this->since($sessionId, 0, 5000);
        $start = 0;
        foreach ($all as $i => $m) {
            if ($m['role'] === 'system_note' && !empty($m['meta']['rollover'])) {
                $start = $i;
            }
        }
        return array_slice($all, $start);
    }

    private function decode(array $row): array
    {
        $row['content'] = json_decode((string) $row['content'], true) ?? $row['content'];
        $row['provider_raw'] = $row['provider_raw'] !== null ? json_decode((string) $row['provider_raw'], true) : null;
        $row['meta'] = $row['meta'] !== null ? (json_decode((string) $row['meta'], true) ?: []) : [];
        return $row;
    }
}
