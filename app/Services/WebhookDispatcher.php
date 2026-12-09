<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Database;
use Joseph\Core\Logger;

/**
 * Matches domain events to configured webhooks, signs and delivers the
 * payload, and retries failed deliveries with backoff.
 */
final class WebhookDispatcher
{
    public function __construct(
        private Database $db,
        private SettingsService $settings,
        private HttpClient $http,
        private Logger $logger
    ) {
    }

    public function handle(string $event, array $payload): void
    {
        if (!(bool) $this->settings->get('webhooks.enabled', true)) {
            return;
        }
        if ($event === '*') {
            return;
        }

        $projectId = $payload['project']['id'] ?? null;

        $sql = 'SELECT * FROM ' . $this->db->table('webhooks') . ' WHERE is_active = 1'
            . ' AND (project_id IS NULL' . ($projectId !== null ? ' OR project_id = :project_id' : '') . ')';
        $params = $projectId !== null ? ['project_id' => $projectId] : [];
        $webhooks = $this->db->fetchAll($sql, $params);

        foreach ($webhooks as $webhook) {
            if (!$this->matchesEvent($webhook, $event)) {
                continue;
            }
            if (!$this->matchesFilters($webhook, $event, $payload)) {
                continue;
            }

            $body = json_encode(['event' => $event, 'timestamp' => date('c')] + $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $id = $this->db->insert('webhook_deliveries', [
                'webhook_id' => $webhook['id'],
                'event' => $event,
                'payload' => $body,
                'status' => 'pending',
                'attempts' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->deliver($id);
        }
    }

    public function deliver(int $deliveryId): void
    {
        $delivery = $this->db->fetchOne(
            'SELECT d.*, w.url AS webhook_url, w.secret AS webhook_secret FROM '
            . $this->db->table('webhook_deliveries') . ' d JOIN ' . $this->db->table('webhooks') . ' w ON w.id = d.webhook_id'
            . ' WHERE d.id = :id',
            ['id' => $deliveryId]
        );
        if ($delivery === null) {
            return;
        }

        $body = $delivery['payload'];
        $signature = 'sha256=' . hash_hmac('sha256', $body, $delivery['webhook_secret']);
        $headers = [
            'Content-Type' => 'application/json',
            'X-Joseph-Event' => $delivery['event'],
            'X-Joseph-Delivery' => (string) $delivery['id'],
            'X-Joseph-Signature' => $signature,
        ];

        $timeout = (int) $this->settings->get('webhooks.timeout', 5);
        $result = $this->http->post($delivery['webhook_url'], $body, $headers, $timeout);

        $attempts = (int) $delivery['attempts'] + 1;
        $status = $result['ok'] ? 'success' : 'pending';
        $nextRetry = null;

        if (!$result['ok']) {
            if ($attempts >= 3) {
                $status = 'failed';
            } else {
                $delay = $attempts === 1 ? 60 : 600;
                $nextRetry = date('Y-m-d H:i:s', time() + $delay);
            }
        }

        $this->db->update('webhook_deliveries', [
            'status' => $status,
            'attempts' => $attempts,
            'response_code' => $result['status'],
            'response_body' => $result['body'] !== '' ? substr($result['body'], 0, 4096) : null,
            'error' => $result['error'],
            'next_retry_at' => $nextRetry,
            'delivered_at' => $result['ok'] ? date('Y-m-d H:i:s') : null,
        ], 'id = :id', ['id' => $delivery['id']]);
    }

    public function retryPending(int $limit = 20): int
    {
        $rows = $this->db->fetchAll(
            'SELECT id FROM ' . $this->db->table('webhook_deliveries')
            . ' WHERE status = :status AND next_retry_at IS NOT NULL AND next_retry_at <= NOW() LIMIT ' . $limit,
            ['status' => 'pending']
        );
        foreach ($rows as $row) {
            $this->deliver((int) $row['id']);
        }
        return count($rows);
    }

    public function test(int $webhookId): array
    {
        $webhook = $this->db->fetchOne('SELECT * FROM ' . $this->db->table('webhooks') . ' WHERE id = :id', ['id' => $webhookId]);
        if ($webhook === null) {
            return ['ok' => false, 'error' => 'Webhook not found'];
        }

        $body = json_encode([
            'event' => 'webhook.test',
            'timestamp' => date('c'),
            'data' => ['message' => 'Test delivery from Joseph'],
        ], JSON_UNESCAPED_SLASHES);

        $signature = 'sha256=' . hash_hmac('sha256', $body, $webhook['secret']);
        $result = $this->http->post($webhook['url'], $body, [
            'Content-Type' => 'application/json',
            'X-Joseph-Event' => 'webhook.test',
            'X-Joseph-Signature' => $signature,
        ], (int) $this->settings->get('webhooks.timeout', 5));

        return $result;
    }

    private function matchesEvent(array $webhook, string $event): bool
    {
        $events = json_decode((string) $webhook['events'], true) ?: [];
        return in_array('*', $events, true) || in_array($event, $events, true);
    }

    private function matchesFilters(array $webhook, string $event, array $payload): bool
    {
        if (empty($webhook['filters'])) {
            return true;
        }
        $filters = json_decode((string) $webhook['filters'], true) ?: [];

        // Column-transition filters only make sense for moves; they must
        // not silence unrelated events on the same webhook.
        if ($event !== 'task.moved') {
            return true;
        }

        $from = (int) ($payload['from_column']['id'] ?? -1);
        $to = (int) ($payload['to_column']['id'] ?? -1);
        if (isset($filters['from_column_id']) && $from !== (int) $filters['from_column_id']) {
            return false;
        }
        if (isset($filters['to_column_id']) && $to !== (int) $filters['to_column_id']) {
            return false;
        }

        return true;
    }
}
