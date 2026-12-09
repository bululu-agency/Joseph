<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\HttpException;
use Joseph\Core\Response;
use Joseph\Services\EventCatalog;

/**
 * Webhook management for both scopes: global (admins) and per project
 * (project owner or admin). Pages host the WebhookManager island; the
 * JSON endpoints below also serve the token API.
 */
final class WebhookController extends Controller
{
    // ---- Pages ----

    public function adminPage(array $params): Response
    {
        return $this->render('settings/webhooks', [
            'activeNav' => 'settings',
            'island' => $this->islandProps(null),
            'options' => [
                'enabled' => (bool) $this->app->settings->get('webhooks.enabled', true),
                'allow_private' => (bool) $this->app->settings->get('webhooks.allow_private', false),
            ],
        ]);
    }

    public function saveOptions(array $params): Response
    {
        $this->app->settings->set('webhooks.enabled', $this->request->post('enabled') ? '1' : '0');
        $this->app->settings->set('webhooks.allow_private', $this->request->post('allow_private') ? '1' : '0');
        \Joseph\Core\Session::flash('success', t('webhooks.options_saved'));
        return $this->redirectTo('/admin/settings/webhooks');
    }

    public function projectPage(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($projectId));
        $project = $this->app->projects->find($projectId);

        return $this->render('projects/webhooks', [
            'activeNav' => 'projects',
            'activeProjectId' => $projectId,
            'project' => $project,
            'island' => $this->islandProps($projectId),
        ]);
    }

    private function islandProps(?int $projectId): array
    {
        $columns = $projectId !== null
            ? array_map(static fn ($c) => ['id' => (int) $c['id'], 'name' => $c['name']], $this->app->columns->listForProject($projectId))
            : [];

        // project.created cannot fire for an existing project; CRM events only for CRM projects
        $groups = $projectId === null
            ? EventCatalog::groups()
            : EventCatalog::groups(false, $this->app->projects->find($projectId)['type'] === 'crm');

        return [
            'projectId' => $projectId,
            'eventGroups' => $groups,
            'columns' => $columns,
            'webhooks' => $this->listFor($projectId),
        ];
    }

    // ---- JSON ----

    public function events(array $params): Response
    {
        return $this->json(['groups' => EventCatalog::groups()]);
    }

    public function index(array $params): Response
    {
        $projectId = $this->scopeProjectId();
        $this->authorizeScope($projectId);
        return $this->json(['webhooks' => $this->listFor($projectId)]);
    }

    public function store(array $params): Response
    {
        $projectId = $this->scopeProjectId();
        $this->authorizeScope($projectId);

        $data = $this->validated(true);
        $id = $this->app->db->insert('webhooks', $data + [
            'project_id' => $projectId,
            'secret' => bin2hex(random_bytes(24)),
            'created_by' => $this->userId(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->json(['webhook' => $this->present($this->load($id))], 201);
    }

    public function update(array $params): Response
    {
        $webhook = $this->authorizedWebhook((int) $params['id']);
        $data = $this->validated(false, $webhook);
        if ($data !== []) {
            $this->app->db->update('webhooks', $data, 'id = :id', ['id' => $webhook['id']]);
        }
        return $this->json(['webhook' => $this->present($this->load((int) $webhook['id']))]);
    }

    public function destroy(array $params): Response
    {
        $webhook = $this->authorizedWebhook((int) $params['id']);
        $this->app->db->delete('webhooks', 'id = :id', ['id' => $webhook['id']]);
        return $this->json(['deleted' => true]);
    }

    public function rotateSecret(array $params): Response
    {
        $webhook = $this->authorizedWebhook((int) $params['id']);
        $this->app->db->update('webhooks', [
            'secret' => bin2hex(random_bytes(24)),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $webhook['id']]);
        return $this->json(['webhook' => $this->present($this->load((int) $webhook['id']))]);
    }

    public function test(array $params): Response
    {
        $webhook = $this->authorizedWebhook((int) $params['id']);
        return $this->json($this->app->webhooks->test((int) $webhook['id']));
    }

    public function deliveries(array $params): Response
    {
        $webhook = $this->authorizedWebhook((int) $params['id']);
        $rows = $this->app->db->fetchAll(
            'SELECT id, event, status, attempts, response_code, error, created_at, delivered_at, next_retry_at FROM '
            . $this->app->db->table('webhook_deliveries') . ' WHERE webhook_id = :id ORDER BY id DESC LIMIT 25',
            ['id' => $webhook['id']]
        );
        return $this->json(['deliveries' => $rows]);
    }

    public function redeliver(array $params): Response
    {
        $delivery = $this->app->db->fetchOne(
            'SELECT webhook_id FROM ' . $this->app->db->table('webhook_deliveries') . ' WHERE id = :id',
            ['id' => (int) $params['id']]
        );
        if ($delivery === null) {
            throw new HttpException(404, t('webhooks.delivery_not_found'));
        }
        $this->authorizedWebhook((int) $delivery['webhook_id']);
        $this->app->webhooks->deliver((int) $params['id']);
        return $this->json(['redelivered' => true]);
    }

    // ---- Internals ----

    private function scopeProjectId(): ?int
    {
        $raw = $this->request->input('project_id');
        return ($raw === null || $raw === '' || $raw === 'global') ? null : (int) $raw;
    }

    private function authorizeScope(?int $projectId): void
    {
        if ($projectId === null) {
            $this->app->gate->authorize($this->app->gate->isAdmin(), 'Only admins can manage global webhooks.');
            return;
        }
        $this->app->projects->find($projectId);
        $this->app->gate->authorize($this->app->gate->canManageProject($projectId));
    }

    private function authorizedWebhook(int $id): array
    {
        $webhook = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('webhooks') . ' WHERE id = :id', ['id' => $id]);
        if ($webhook === null) {
            throw new HttpException(404, t('webhooks.not_found'));
        }
        $this->authorizeScope($webhook['project_id'] !== null ? (int) $webhook['project_id'] : null);
        return $webhook;
    }

    private function load(int $id): array
    {
        return $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('webhooks') . ' WHERE id = :id', ['id' => $id]);
    }

    private function listFor(?int $projectId): array
    {
        $rows = $projectId === null
            ? $this->app->db->fetchAll('SELECT * FROM ' . $this->app->db->table('webhooks') . ' WHERE project_id IS NULL ORDER BY id DESC')
            : $this->app->db->fetchAll('SELECT * FROM ' . $this->app->db->table('webhooks') . ' WHERE project_id = :p ORDER BY id DESC', ['p' => $projectId]);
        return array_map($this->present(...), $rows);
    }

    private function present(array $w): array
    {
        $last = $this->app->db->fetchOne(
            'SELECT status, created_at FROM ' . $this->app->db->table('webhook_deliveries') . ' WHERE webhook_id = :id ORDER BY id DESC LIMIT 1',
            ['id' => $w['id']]
        );
        return [
            'id' => (int) $w['id'],
            'project_id' => $w['project_id'] !== null ? (int) $w['project_id'] : null,
            'name' => $w['name'],
            'url' => $w['url'],
            'secret' => $w['secret'],
            'events' => json_decode((string) $w['events'], true) ?: [],
            'filters' => json_decode((string) ($w['filters'] ?? ''), true) ?: new \stdClass(),
            'is_active' => (bool) $w['is_active'],
            'created_at' => $w['created_at'],
            'last_delivery' => $last,
        ];
    }

    /**
     * @return array<string, mixed> columns ready for insert/update. On
     *         update only the keys the caller sent are returned.
     */
    private function validated(bool $creating, ?array $existing = null): array
    {
        $in = $this->request->all();
        $out = [];
        $errors = [];

        if ($creating || array_key_exists('name', $in)) {
            $name = trim((string) ($in['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) {
                $errors['name'] = t('webhooks.name_invalid');
            }
            $out['name'] = $name;
        }

        if ($creating || array_key_exists('url', $in)) {
            $url = trim((string) ($in['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 500 || !$this->app->http->isUrlSafe($url)) {
                $errors['url'] = t('webhooks.url_invalid');
            }
            $out['url'] = $url;
        }

        if ($creating || array_key_exists('events', $in)) {
            $events = is_array($in['events'] ?? null) ? array_values(array_unique(array_map('strval', $in['events']))) : [];
            $known = EventCatalog::names();
            $events = in_array('*', $events, true) ? ['*'] : array_values(array_intersect($events, $known));
            if ($events === []) {
                $errors['events'] = t('webhooks.events_required');
            }
            $out['events'] = json_encode($events);
        }

        if (array_key_exists('filters', $in)) {
            $filters = [];
            foreach (['from_column_id', 'to_column_id'] as $key) {
                if (!empty($in['filters'][$key])) {
                    $filters[$key] = (int) $in['filters'][$key];
                }
            }
            $out['filters'] = $filters === [] ? null : json_encode($filters);
        }

        if (array_key_exists('is_active', $in)) {
            $out['is_active'] = filter_var($in['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        } elseif ($creating) {
            $out['is_active'] = 1;
        }

        if ($errors !== []) {
            throw new HttpException(422, t('validation.failed'), $errors);
        }

        $out['updated_at'] = date('Y-m-d H:i:s');
        return $out;
    }
}
