<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\HttpException;

/**
 * CRM mode: contacts, interaction logging, and pipeline metrics (§12).
 */
final class CrmService
{
    public function __construct(private Database $db, private EventBus $events)
    {
    }

    public function contacts(int $projectId, string $query = ''): array
    {
        if ($query !== '') {
            return $this->db->fetchAll(
                'SELECT * FROM ' . $this->db->table('crm_contacts')
                . ' WHERE project_id = :pid AND (name LIKE :q_name OR company LIKE :q_company OR email LIKE :q_email) ORDER BY name ASC LIMIT 20',
                ['pid' => $projectId, 'q_name' => '%' . $query . '%', 'q_company' => '%' . $query . '%', 'q_email' => '%' . $query . '%']
            );
        }
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->db->table('crm_contacts') . ' WHERE project_id = :pid ORDER BY name ASC',
            ['pid' => $projectId]
        );
    }

    public function createContact(int $projectId, int $userId, array $data): array
    {
        $id = $this->db->insert('crm_contacts', [
            'project_id' => $projectId,
            'company' => $data['company'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $contact = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('crm_contacts') . ' WHERE id = :id', ['id' => $id]);
        $this->events->emit('crm.contact_created', ['project' => ['id' => $projectId], 'data' => ['contact' => $contact]]);
        return $contact;
    }

    public function findContact(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM ' . $this->db->table('crm_contacts') . ' WHERE id = :id', ['id' => $id]);
    }

    public function updateContact(int $id, array $data): array
    {
        $contact = $this->findContact($id);
        if ($contact === null) {
            throw new HttpException(404, t('crm.contact_not_found'));
        }
        $allowed = array_intersect_key($data, array_flip(['name', 'company', 'email', 'phone', 'notes']));
        if (isset($allowed['name']) && trim((string) $allowed['name']) === '') {
            throw new HttpException(422, t('crm.contact_name_required'));
        }
        if ($allowed !== []) {
            $allowed['updated_at'] = date('Y-m-d H:i:s');
            $this->db->update('crm_contacts', $allowed, 'id = :id', ['id' => $id]);
        }
        $updated = $this->findContact($id);
        $this->events->emit('crm.contact_updated', [
            'project' => ['id' => (int) $contact['project_id']],
            'data' => ['contact' => $updated, 'previous' => $contact],
        ]);
        return $updated;
    }

    public function logInteraction(int $taskId, int $userId, array $data, string $source = 'web', ?int $agentRunId = null): array
    {
        $id = $this->db->insert('crm_interactions', [
            'task_id' => $taskId,
            'user_id' => $userId,
            'type' => $data['type'] ?? 'note',
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'] ?? null,
            'outcome' => $data['outcome'] ?? null,
            'duration_min' => $data['duration_min'] ?? null,
            'occurred_at' => $data['occurred_at'] ?? date('Y-m-d H:i:s'),
            'next_action' => $data['next_action'] ?? null,
            'next_action_at' => $data['next_action_at'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $interaction = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('crm_interactions') . ' WHERE id = :id', ['id' => $id]);

        $task = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('tasks') . ' WHERE id = :id', ['id' => $taskId]);
        $this->db->insert('task_activity', [
            'task_id' => $taskId,
            'actor_id' => $userId,
            'type' => 'interaction',
            'payload' => json_encode(['interaction_id' => $id, 'type' => $interaction['type']]),
            'source' => $source,
            'agent_run_id' => $agentRunId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->events->emit('crm.interaction_logged', [
            'project' => ['id' => $task['project_id']],
            'data' => ['task' => $task, 'interaction' => $interaction],
        ]);

        return $interaction;
    }

    public function interactions(int $taskId): array
    {
        return $this->db->fetchAll(
            'SELECT i.*, u.name AS user_name FROM ' . $this->db->table('crm_interactions') . ' i '
            . 'LEFT JOIN ' . $this->db->table('users') . ' u ON u.id = i.user_id '
            . 'WHERE i.task_id = :tid ORDER BY i.occurred_at DESC',
            ['tid' => $taskId]
        );
    }

    public function interactionProjectId(int $id): ?int
    {
        $pid = $this->db->fetchColumn(
            'SELECT t.project_id FROM ' . $this->db->table('crm_interactions') . ' i '
            . 'JOIN ' . $this->db->table('tasks') . ' t ON t.id = i.task_id WHERE i.id = :id',
            ['id' => $id]
        );
        return $pid === false || $pid === null ? null : (int) $pid;
    }

    public function updateInteraction(int $id, array $data): array
    {
        $allowed = array_intersect_key($data, array_flip(['type', 'subject', 'body', 'outcome', 'duration_min', 'occurred_at', 'next_action', 'next_action_at']));
        if ($allowed !== []) {
            $this->db->update('crm_interactions', $allowed, 'id = :id', ['id' => $id]);
        }
        $row = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('crm_interactions') . ' WHERE id = :id', ['id' => $id]);
        if ($row === null) {
            throw new HttpException(404, t('crm.interaction_not_found'));
        }
        return $row;
    }

    public function deleteInteraction(int $id): void
    {
        $this->db->delete('crm_interactions', 'id = :id', ['id' => $id]);
    }

    public function pipelineMetrics(int $projectId): array
    {
        $project = $this->db->fetchOne('SELECT currency FROM ' . $this->db->table('projects') . ' WHERE id = :id', ['id' => $projectId]);
        $currency = $project['currency'] ?? 'USD';

        $open = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt, COALESCE(SUM(t.deal_value), 0) AS value, '
            . 'COALESCE(SUM(t.deal_value * COALESCE(t.probability, 0) / 100), 0) AS weighted, '
            . 'COALESCE(SUM(t.opportunity_cost), 0) AS cost '
            . 'FROM ' . $this->db->table('tasks') . ' t JOIN ' . $this->db->table('columns') . ' c ON c.id = t.column_id '
            . 'WHERE t.project_id = :pid AND c.crm_stage = :open',
            ['pid' => $projectId, 'open' => 'open']
        );

        $won = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt, COALESCE(SUM(t.deal_value), 0) AS value FROM ' . $this->db->table('tasks') . ' t '
            . 'JOIN ' . $this->db->table('columns') . ' c ON c.id = t.column_id '
            . "WHERE t.project_id = :pid AND c.crm_stage = 'won' AND t.closed_at >= :since",
            ['pid' => $projectId, 'since' => date('Y-m-d H:i:s', time() - 30 * 86400)]
        );

        $lost = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt, COALESCE(SUM(t.deal_value), 0) AS value FROM ' . $this->db->table('tasks') . ' t '
            . 'JOIN ' . $this->db->table('columns') . ' c ON c.id = t.column_id '
            . "WHERE t.project_id = :pid AND c.crm_stage = 'lost' AND t.closed_at >= :since",
            ['pid' => $projectId, 'since' => date('Y-m-d H:i:s', time() - 30 * 86400)]
        );

        $byStage = $this->db->fetchAll(
            'SELECT c.id AS column_id, c.name, COUNT(t.id) AS count, COALESCE(SUM(t.deal_value), 0) AS value '
            . 'FROM ' . $this->db->table('columns') . ' c '
            . 'LEFT JOIN ' . $this->db->table('tasks') . " t ON t.column_id = c.id AND t.project_id = c.project_id "
            . 'WHERE c.project_id = :pid GROUP BY c.id, c.name, c.position ORDER BY c.position ASC',
            ['pid' => $projectId]
        );

        $overdue = (int) $this->db->fetchColumn(
            'SELECT COUNT(DISTINCT i.task_id) FROM ' . $this->db->table('crm_interactions') . ' i '
            . 'JOIN ' . $this->db->table('tasks') . ' t ON t.id = i.task_id '
            . 'WHERE t.project_id = :pid AND i.next_action_at IS NOT NULL AND i.next_action_at < NOW()',
            ['pid' => $projectId]
        );

        $wonCount = (int) $won['cnt'];
        $lostCount = (int) $lost['cnt'];
        $denominator = $wonCount + $lostCount;
        $openCount = (int) $open['cnt'];

        return [
            'currency' => $currency,
            'open_deals' => $openCount,
            'open_value' => (float) $open['value'],
            'weighted_value' => (float) $open['weighted'],
            'won_count_30d' => $wonCount,
            'won_value_30d' => (float) $won['value'],
            'lost_count_30d' => $lostCount,
            'lost_value_30d' => (float) $lost['value'],
            'win_rate_30d' => $denominator > 0 ? round($wonCount / $denominator, 2) : null,
            'avg_deal_value' => $openCount > 0 ? round(((float) $open['value']) / $openCount, 2) : 0.0,
            'total_opportunity_cost_open' => (float) $open['cost'],
            'by_stage' => array_map(static fn ($row) => [
                'column_id' => (int) $row['column_id'],
                'name' => $row['name'],
                'count' => (int) $row['count'],
                'value' => (float) $row['value'],
            ], $byStage),
            'overdue_next_actions' => $overdue,
        ];
    }
}
