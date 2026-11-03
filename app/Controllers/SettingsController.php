<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\HttpException;
use Joseph\Core\Response;
use Joseph\Core\Session;

final class SettingsController extends Controller
{
    public function general(array $params): Response
    {
        return $this->render('settings/general', ['settings' => $this->app->settings]);
    }

    public function saveGeneral(array $params): Response
    {
        $name = trim((string) $this->request->post('app_name', ''));
        $fromName = trim((string) $this->request->post('from_name', ''));
        $fromEmail = trim((string) $this->request->post('from_email', ''));

        if ($name !== '') {
            $this->app->settings->set('app.name', $name);
        }
        $this->app->settings->set('mail.from_name', $fromName);
        $this->app->settings->set('mail.from_email', $fromEmail);
        $this->app->settings->set('notifications.task_assigned', $this->request->post('notif_task_assigned') ? '1' : '0');
        $this->app->settings->set('notifications.task_moved', $this->request->post('notif_task_moved') ? '1' : '0');
        $this->app->settings->set('notifications.comment_added', $this->request->post('notif_comment_added') ? '1' : '0');

        Session::flash('success', 'Settings saved.');
        return $this->redirectTo('/admin/settings');
    }

    public function smtp(array $params): Response
    {
        return $this->render('settings/smtp', ['smtp' => $this->app->settings->smtp()]);
    }

    public function saveSmtp(array $params): Response
    {
        $this->app->settings->set('smtp.enabled', $this->request->post('enabled') ? '1' : '0');
        $this->app->settings->set('smtp.host', trim((string) $this->request->post('host', '')));
        $this->app->settings->set('smtp.port', (string) (int) $this->request->post('port', 587));
        $this->app->settings->set('smtp.encryption', (string) $this->request->post('encryption', 'tls'));
        $this->app->settings->set('smtp.username', trim((string) $this->request->post('username', '')));

        $password = (string) $this->request->post('password', '');
        if ($password !== '') {
            $this->app->settings->set('smtp.password', $password, true);
        }

        $this->app->settings->set('smtp.timeout', (string) max(1, (int) $this->request->post('timeout', 10)));
        $this->app->settings->set('mail.fallback_to_php_mail', $this->request->post('fallback') ? '1' : '0');

        Session::flash('success', 'SMTP settings saved.');
        return $this->redirectTo('/admin/settings/smtp');
    }

    public function testSmtp(array $params): Response
    {
        $to = (string) $this->request->input('to', '');
        if ($to === '') {
            return $this->jsonError('Enter an email address to send the test to.', 422);
        }
        $result = $this->app->mailer->test($to);
        return $this->json($result);
    }

    public function webhooks(array $params): Response
    {
        $webhooks = $this->app->db->fetchAll(
            'SELECT * FROM ' . $this->app->db->table('webhooks') . ' WHERE project_id IS NULL ORDER BY created_at DESC'
        );
        foreach ($webhooks as &$w) {
            $w['events'] = json_decode((string) $w['events'], true) ?: [];
        }
        return $this->render('settings/webhooks', ['webhooks' => $webhooks]);
    }

    public function storeWebhook(array $params): Response
    {
        return $this->saveWebhook(null, null);
    }

    public function updateWebhook(array $params): Response
    {
        return $this->saveWebhook((int) $params['id'], null);
    }

    private function saveWebhook(?int $id, ?int $projectId): Response
    {
        $name = trim((string) $this->request->post('name', ''));
        $url = trim((string) $this->request->post('url', ''));
        $events = (array) $this->request->post('events', []);

        if ($name === '' || $url === '' || $events === []) {
            Session::flash('error', 'Name, URL and at least one event are required.');
            return $this->back();
        }

        if (!$this->app->http->isUrlSafe($url)) {
            Session::flash('error', 'That URL is not allowed (must be a public http(s) address).');
            return $this->back();
        }

        $data = [
            'project_id' => $projectId,
            'name' => $name,
            'url' => $url,
            'events' => json_encode($events),
            'is_active' => $this->request->post('is_active', '1') ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($id === null) {
            $data['secret'] = bin2hex(random_bytes(24));
            $data['created_by'] = $this->userId();
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->app->db->insert('webhooks', $data);
        } else {
            $this->app->db->update('webhooks', $data, 'id = :id', ['id' => $id]);
        }

        Session::flash('success', 'Webhook saved.');
        return $this->back();
    }

    public function deleteWebhook(array $params): Response
    {
        $this->app->db->delete('webhooks', 'id = :id', ['id' => (int) $params['id']]);
        return $this->back();
    }

    public function testWebhook(array $params): Response
    {
        $result = $this->app->webhooks->test((int) $params['id']);
        return $this->json($result);
    }

    public function deliveries(array $params): Response
    {
        $id = (int) $params['id'];
        $webhook = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('webhooks') . ' WHERE id = :id', ['id' => $id]);
        if ($webhook === null) {
            throw new HttpException(404, 'Webhook not found');
        }
        $deliveries = $this->app->db->fetchAll(
            'SELECT * FROM ' . $this->app->db->table('webhook_deliveries') . ' WHERE webhook_id = :id ORDER BY created_at DESC LIMIT 50',
            ['id' => $id]
        );
        return $this->render('settings/webhook-form', ['webhook' => $webhook, 'deliveries' => $deliveries]);
    }

    public function redeliver(array $params): Response
    {
        $this->app->webhooks->deliver((int) $params['id']);
        return $this->json(['redelivered' => true]);
    }

    public function mcp(array $params): Response
    {
        $tokens = $this->app->db->fetchAll(
            'SELECT t.*, u.name AS user_name FROM ' . $this->app->db->table('mcp_tokens') . ' t '
            . 'JOIN ' . $this->app->db->table('users') . ' u ON u.id = t.user_id ORDER BY t.created_at DESC'
        );
        return $this->render('settings/mcp', [
            'mcpSettings' => $this->app->settings->all('mcp.'),
            'tokens' => $tokens,
        ]);
    }

    public function saveMcp(array $params): Response
    {
        $this->app->settings->set('mcp.enabled', $this->request->post('enabled') ? '1' : '0');
        $this->app->settings->set('mcp.allow_user_tokens', $this->request->post('allow_user_tokens') ? '1' : '0');
        $this->app->settings->set('mcp.max_token_days', (string) max(0, (int) $this->request->post('max_token_days', 365)));
        $this->app->settings->set('mcp.rate_limit_per_minute', (string) max(1, (int) $this->request->post('rate_limit_per_minute', 120)));
        $this->app->settings->set('mcp.log_retention_days', (string) max(1, (int) $this->request->post('log_retention_days', 90)));
        $this->app->settings->set('mcp.log_bodies', $this->request->post('log_bodies') ? '1' : '0');

        Session::flash('success', 'Agent (MCP) settings saved.');
        return $this->redirectTo('/admin/settings/mcp');
    }

    public function mcpLog(array $params): Response
    {
        $filters = $this->request->all();
        $where = ['1=1'];
        $queryParams = [];

        foreach (['user_id' => 'r.user_id', 'token_id' => 'r.token_id', 'tool' => 'r.tool_name', 'outcome' => 'r.outcome'] as $key => $col) {
            if (!empty($filters[$key])) {
                $where[] = "$col = :$key";
                $queryParams[$key] = $filters[$key];
            }
        }

        $rows = $this->app->db->fetchAll(
            'SELECT r.*, u.name AS user_name FROM ' . $this->app->db->table('mcp_requests') . ' r '
            . 'LEFT JOIN ' . $this->app->db->table('users') . ' u ON u.id = r.user_id '
            . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC LIMIT 200',
            $queryParams
        );

        return $this->render('settings/mcp-log', ['rows' => $rows]);
    }

    public function system(array $params): Response
    {
        $migrator = new \Joseph\Database\Migrator($this->app->db, $this->app->baseDir . '/database/migrations');
        return $this->render('settings/general', [
            'settings' => $this->app->settings,
            'migrationStatus' => $migrator->status(),
            'version' => $this->app->vite->version(),
        ]);
    }

    public function migrate(array $params): Response
    {
        $migrator = new \Joseph\Database\Migrator($this->app->db, $this->app->baseDir . '/database/migrations');
        $count = $migrator->up();
        Session::flash('success', $count === 0 ? 'Nothing to migrate.' : "Applied {$count} migration(s).");
        return $this->redirectTo('/admin/system');
    }
}
