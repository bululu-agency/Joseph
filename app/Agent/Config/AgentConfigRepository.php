<?php

declare(strict_types=1);

namespace Joseph\Agent\Config;

use Joseph\Core\Database;

final class AgentConfigRepository
{
    public const FIELDS = [
        'is_enabled', 'connection_id', 'model', 'effort', 'max_output_tokens', 'max_steps',
        'approval_policy', 'system_prompt', 'tool_denylist', 'daily_user_token_limit', 'monthly_project_token_limit',
    ];

    public function __construct(private Database $db)
    {
    }

    public static function scopeKey(?int $projectId): string
    {
        return $projectId === null ? 'global' : 'project:' . $projectId;
    }

    public function get(?int $projectId): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('agent_configs') . ' WHERE scope_key = :k',
            ['k' => self::scopeKey($projectId)]
        );
        if ($row !== null && $row['tool_denylist'] !== null) {
            $row['tool_denylist'] = json_decode((string) $row['tool_denylist'], true) ?: [];
        }
        return $row;
    }

    /** Only the keys present in $input are written; null clears an override. */
    public function save(?int $projectId, array $input, int $userId): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            $v = $input[$field];
            if ($v === '' || $v === null) {
                $data[$field] = null;
            } elseif ($field === 'tool_denylist') {
                $data[$field] = json_encode(array_values(array_filter((array) $v, 'is_string')));
            } elseif ($field === 'is_enabled') {
                $data[$field] = $v ? 1 : 0;
            } else {
                $data[$field] = $v;
            }
        }
        $data['updated_by'] = $userId > 0 ? $userId : null;
        $data['updated_at'] = date('Y-m-d H:i:s');

        if ($this->get($projectId) === null) {
            $data['scope_key'] = self::scopeKey($projectId);
            $data['project_id'] = $projectId;
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('agent_configs', $data);
        } else {
            $this->db->update('agent_configs', $data, 'scope_key = :k', ['k' => self::scopeKey($projectId)]);
        }
        return $this->get($projectId);
    }

    public function deleteProjectOverride(int $projectId): void
    {
        $this->db->delete('agent_configs', 'scope_key = :k', ['k' => self::scopeKey($projectId)]);
    }
}
