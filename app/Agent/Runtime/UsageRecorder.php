<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;

final class UsageRecorder
{
    public function __construct(private Database $db, private RunRepository $runs)
    {
    }

    public function record(int $runId, int $userId, int $projectId, ?int $connectionId, string $model, array $usage, bool $errored = false): void
    {
        $in = (int) ($usage['in'] ?? 0);
        $out = (int) ($usage['out'] ?? 0);
        $this->db->query(
            'INSERT INTO ' . $this->db->table('agent_usage')
            . ' (usage_date, user_id, project_id, connection_id, model, requests, errors, input_tokens, output_tokens, cache_read_tokens, cache_write_tokens) '
            . 'VALUES (:d, :u, :p, :c, :m, 1, :e, :i, :o, :cr, :cw) '
            . 'ON DUPLICATE KEY UPDATE requests = requests + 1, errors = errors + VALUES(errors), '
            . 'input_tokens = input_tokens + VALUES(input_tokens), output_tokens = output_tokens + VALUES(output_tokens), '
            . 'cache_read_tokens = cache_read_tokens + VALUES(cache_read_tokens), cache_write_tokens = cache_write_tokens + VALUES(cache_write_tokens)',
            [
                'd' => gmdate('Y-m-d'), 'u' => $userId, 'p' => $projectId, 'c' => $connectionId ?? 0, 'm' => mb_substr($model, 0, 150),
                'e' => $errored ? 1 : 0, 'i' => $in, 'o' => $out, 'cr' => (int) ($usage['cacheRead'] ?? 0), 'cw' => (int) ($usage['cacheWrite'] ?? 0),
            ]
        );
        if ($in + $out > 0) {
            $this->runs->addTokens($runId, $in, $out);
        }
    }
}
