<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Agent\Config\AgentConfigRepository;
use Joseph\Core\HttpException;
use Joseph\Core\Response;

final class AgentAdminController extends Controller
{
    private const SETTINGS = [
        'agent.enabled' => 'bool',
        'agent.inline_worker' => ['auto', 'on', 'off'],
        'agent.tick_budget_sec' => [5, 55],
        'agent.max_retries' => [0, 8],
        'agent.max_active_runs_per_user' => [1, 20],
        'agent.global_monthly_token_limit' => [0, null],
        'agent.context_token_limit' => [8000, 1000000],
        'agent.tool_result_max_chars' => [1000, 200000],
        'agent.mcp_cache_ttl' => [60, 2592000],
        'agent.retention_days' => [0, 3650],
    ];

    private const DEFAULTS = [
        'agent.enabled' => '0', 'agent.inline_worker' => 'auto', 'agent.tick_budget_sec' => '25', 'agent.max_retries' => '3',
        'agent.max_active_runs_per_user' => '3', 'agent.global_monthly_token_limit' => '0', 'agent.context_token_limit' => '120000',
        'agent.tool_result_max_chars' => '20000', 'agent.mcp_cache_ttl' => '86400', 'agent.retention_days' => '180',
    ];

    private const ADMIN_ONLY_CONFIG = ['connection_id', 'daily_user_token_limit', 'monthly_project_token_limit', 'max_output_tokens'];

    public function page(array $params): Response
    {
        return $this->render('settings/agent', ['activeNav' => 'settings']);
    }

    public function projectPage(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        return $this->render('projects/agent', ['project' => $this->app->projects->find($id), 'activeNav' => 'projects']);
    }

    public function bootstrap(array $params): Response
    {
        $agent = $this->app->agent();
        $settings = [];
        foreach (array_keys(self::SETTINGS) as $key) {
            $value = $this->app->settings->get($key, self::DEFAULTS[$key]);
            $settings[substr($key, 6)] = is_numeric($value) ? (int) $value : $value;
        }

        return $this->json([
            'settings' => $settings,
            'config' => $agent->configs()->get(null),
            'connections' => $agent->connections()->all(),
            'skills' => array_map([$agent->skillRepository(), 'toPublicArray'], $agent->skillRepository()->listScope(null)),
            'mcpServers' => array_map([$agent->mcpServers(), 'toPublicArray'], $agent->mcpServers()->listScope(null)),
            'cron' => $this->cronInfo(),
            'tools' => $this->toolNames(),
        ]);
    }

    public function saveSettings(array $params): Response
    {
        $input = $this->request->json();
        $errors = [];
        foreach (self::SETTINGS as $key => $rule) {
            $field = substr($key, 6);
            if (!array_key_exists($field, $input)) {
                continue;
            }
            $value = $input[$field];
            if ($rule === 'bool') {
                $this->app->settings->set($key, $value ? '1' : '0');
            } elseif (is_array($rule) && is_string($rule[0])) {
                if (!in_array($value, $rule, true)) {
                    $errors[$field] = 'Invalid value';
                    continue;
                }
                $this->app->settings->set($key, (string) $value);
            } else {
                [$min, $max] = $rule;
                if (!is_numeric($value) || (int) $value < $min || ($max !== null && (int) $value > $max)) {
                    $errors[$field] = 'Out of range';
                    continue;
                }
                $this->app->settings->set($key, (string) (int) $value);
            }
        }
        if ($errors) {
            return $this->jsonError('Invalid settings', 422, $errors);
        }

        if (isset($input['config']) && is_array($input['config'])) {
            $config = $this->validatedConfig($input['config'], true);
            $this->app->agent()->configs()->save(null, $config, $this->userId());
        }
        return $this->json(['saved' => true]);
    }

    public function regenerateCronKey(array $params): Response
    {
        $this->app->settings->set('agent.cron_key', bin2hex(random_bytes(32)), true);
        return $this->json(['cron' => $this->cronInfo()]);
    }

    public function saveConnection(array $params): Response
    {
        $id = isset($params['id']) ? (int) $params['id'] : null;
        $repo = $this->app->agent()->connections();
        if ($id !== null && $repo->find($id) === null) {
            throw new HttpException(404, 'Connection not found');
        }
        $saved = $repo->save($this->request->json(), $id, $this->userId());
        return $this->json(['connection' => $saved], $id === null ? 201 : 200);
    }

    public function deleteConnection(array $params): Response
    {
        $this->app->agent()->connections()->delete((int) $params['id']);
        return $this->json(['deleted' => true]);
    }

    public function testConnection(array $params): Response
    {
        $id = (int) $params['id'];
        $agent = $this->app->agent();
        $conn = $agent->connections()->withSecrets($id);
        if ($conn === null) {
            throw new HttpException(404, 'Connection not found');
        }
        $result = $agent->providers()->make($conn)->test();
        $agent->connections()->recordTest($id, $result['ok'], $result['error'] ?? null);
        return $this->json(['result' => $result, 'connection' => $agent->connections()->findPublic($id)]);
    }

    public function connectionModels(array $params): Response
    {
        $agent = $this->app->agent();
        $conn = $agent->connections()->withSecrets((int) $params['id']);
        if ($conn === null) {
            throw new HttpException(404, 'Connection not found');
        }
        try {
            return $this->json(['models' => $agent->providers()->make($conn)->listModels()]);
        } catch (\Throwable $e) {
            return $this->json(['models' => [], 'error' => $e->getMessage()]);
        }
    }

    public function saveSkill(array $params): Response
    {
        $id = isset($params['id']) ? (int) $params['id'] : null;
        $input = $this->request->json();
        $projectId = $this->scopeProject($input['project_id'] ?? null);
        $repo = $this->app->agent()->skillRepository();
        if ($id !== null) {
            $existing = $repo->find($id) ?? throw new HttpException(404, 'Skill not found');
            $projectId = $existing['project_id'] !== null ? (int) $existing['project_id'] : null;
        }
        return $this->json(['skill' => $repo->save($projectId, $input, $id, $this->userId())], $id === null ? 201 : 200);
    }

    public function deleteSkill(array $params): Response
    {
        $this->app->agent()->skillRepository()->delete((int) $params['id']);
        return $this->json(['deleted' => true]);
    }

    public function saveMcpServer(array $params): Response
    {
        $id = isset($params['id']) ? (int) $params['id'] : null;
        $input = $this->request->json();
        $projectId = $this->scopeProject($input['project_id'] ?? null);
        $repo = $this->app->agent()->mcpServers();
        if ($id !== null) {
            $existing = $repo->find($id) ?? throw new HttpException(404, 'MCP server not found');
            $projectId = $existing['project_id'] !== null ? (int) $existing['project_id'] : null;
        }
        $server = $repo->save($projectId, $input, $id, $this->userId());
        $refresh = $repo->refreshTools((int) $server['id']);
        return $this->json(['server' => $repo->toPublicArray($repo->find((int) $server['id'])), 'refresh' => $refresh], $id === null ? 201 : 200);
    }

    public function deleteMcpServer(array $params): Response
    {
        $this->app->agent()->mcpServers()->delete((int) $params['id']);
        return $this->json(['deleted' => true]);
    }

    public function refreshMcpServer(array $params): Response
    {
        $repo = $this->app->agent()->mcpServers();
        $result = $repo->refreshTools((int) $params['id']);
        return $this->json(['refresh' => $result, 'server' => $repo->toPublicArray($repo->find((int) $params['id']))]);
    }

    public function usage(array $params): Response
    {
        $days = max(1, min(365, (int) $this->request->get('days', 30)));
        $since = date('Y-m-d', time() - ($days - 1) * 86400);
        $db = $this->app->db;
        $u = $db->table('agent_usage');
        $tokens = 'SUM(input_tokens + output_tokens)';

        $q = fn (string $sql) => $db->fetchAll($sql, ['since' => $since]);
        return $this->json([
            'days' => $days,
            'totals' => $db->fetchOne("SELECT COALESCE(SUM(requests),0) AS requests, COALESCE(SUM(errors),0) AS errors, COALESCE($tokens,0) AS tokens FROM $u WHERE usage_date >= :since", ['since' => $since]),
            'byDay' => $q("SELECT usage_date AS label, SUM(requests) AS requests, $tokens AS tokens FROM $u WHERE usage_date >= :since GROUP BY usage_date ORDER BY usage_date"),
            'byUser' => $q("SELECT u.name AS label, SUM(a.requests) AS requests, SUM(a.input_tokens + a.output_tokens) AS tokens FROM $u a LEFT JOIN " . $db->table('users') . " u ON u.id = a.user_id WHERE a.usage_date >= :since GROUP BY a.user_id, u.name ORDER BY tokens DESC LIMIT 20"),
            'byProject' => $q("SELECT p.name AS label, SUM(a.requests) AS requests, SUM(a.input_tokens + a.output_tokens) AS tokens FROM $u a LEFT JOIN " . $db->table('projects') . " p ON p.id = a.project_id WHERE a.usage_date >= :since GROUP BY a.project_id, p.name ORDER BY tokens DESC LIMIT 20"),
            'byModel' => $q("SELECT model AS label, SUM(requests) AS requests, $tokens AS tokens FROM $u WHERE usage_date >= :since GROUP BY model ORDER BY tokens DESC"),
        ]);
    }

    public function health(array $params): Response
    {
        $db = $this->app->db;
        $runs = $db->table('agent_runs');
        $counts = $db->fetchAll("SELECT status, COUNT(*) AS n FROM $runs WHERE status IN ('queued','running','retry_wait','waiting_approval') GROUP BY status");
        $oldestQueued = $db->fetchColumn("SELECT MIN(created_at) FROM $runs WHERE status = 'queued'");
        $recentFailures = $db->fetchAll("SELECT error_code, COUNT(*) AS n FROM $runs WHERE status = 'failed' AND finished_at >= :c GROUP BY error_code ORDER BY n DESC", ['c' => date('Y-m-d H:i:s', time() - 86400)]);
        $lastSeen = (int) $this->app->settings->get('agent.cron_last_seen', 0);

        return $this->json([
            'active' => $counts,
            'oldestQueuedAt' => $oldestQueued ?: null,
            'failures24h' => $recentFailures,
            'cronLastSeen' => $lastSeen > 0 ? gmdate('c', $lastSeen) : null,
            'cronStale' => $lastSeen === 0 || time() - $lastSeen > 900,
            'canFinishRequest' => $this->app->canFinishRequest(),
            'hasOpenssl' => extension_loaded('openssl'),
            'phpVersion' => PHP_VERSION,
        ]);
    }

    public function projectConfig(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $agent = $this->app->agent();
        $isAdmin = $this->app->gate->isAdmin();

        return $this->json([
            'isAdmin' => $isAdmin,
            'config' => $agent->configs()->get($id),
            'effective' => $agent->resolver()->resolve($id),
            'availability' => $agent->resolver()->availability($id),
            'connections' => array_map(static fn (array $c) => ['id' => $c['id'], 'name' => $c['name'], 'provider' => $c['provider']], $agent->connections()->all()),
            'skills' => $isAdmin ? array_map([$agent->skillRepository(), 'toPublicArray'], $agent->skillRepository()->listScope($id)) : [],
            'mcpServers' => $isAdmin ? array_map([$agent->mcpServers(), 'toPublicArray'], $agent->mcpServers()->listScope($id)) : [],
            'tools' => $this->toolNames(),
        ]);
    }

    public function saveProjectConfig(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $isAdmin = $this->app->gate->isAdmin();

        $config = $this->validatedConfig($this->request->json(), $isAdmin);
        $this->app->agent()->configs()->save($id, $config, $this->userId());
        return $this->json(['saved' => true]);
    }

    public function resetProjectConfig(array $params): Response
    {
        $id = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canManageProject($id));
        $this->app->agent()->configs()->deleteProjectOverride($id);
        return $this->json(['reset' => true]);
    }

    private function validatedConfig(array $input, bool $isAdmin): array
    {
        $out = [];
        foreach (AgentConfigRepository::FIELDS as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            if (!$isAdmin && in_array($field, self::ADMIN_ONLY_CONFIG, true)) {
                continue;
            }
            $v = $input[$field];
            $empty = $v === null || $v === '';

            switch ($field) {
                case 'effort':
                    if (!$empty && !in_array($v, ['default', 'low', 'medium', 'high', 'xhigh', 'max'], true)) {
                        throw new HttpException(422, 'Invalid effort');
                    }
                    break;
                case 'approval_policy':
                    if (!$empty && !in_array($v, ['never', 'destructive', 'all_writes'], true)) {
                        throw new HttpException(422, 'Invalid approval policy');
                    }
                    break;
                case 'connection_id':
                    if (!$empty && $this->app->agent()->connections()->find((int) $v) === null) {
                        throw new HttpException(422, 'Unknown connection');
                    }
                    $v = $empty ? null : (int) $v;
                    break;
                case 'max_steps':
                    if (!$empty) {
                        $v = max(1, min(100, (int) $v));
                    }
                    break;
                case 'max_output_tokens':
                    if (!$empty) {
                        $v = max(256, min(200000, (int) $v));
                    }
                    break;
                case 'daily_user_token_limit':
                case 'monthly_project_token_limit':
                    if (!$empty) {
                        $v = max(0, (int) $v);
                    }
                    break;
                case 'model':
                    $v = $empty ? null : mb_substr(trim((string) $v), 0, 150);
                    break;
                case 'system_prompt':
                    $v = $empty ? null : mb_substr((string) $v, 0, 8000);
                    break;
                case 'tool_denylist':
                    $v = is_array($v) ? array_values(array_filter($v, 'is_string')) : null;
                    break;
            }
            $out[$field] = $v;
        }
        return $out;
    }

    private function scopeProject(mixed $projectId): ?int
    {
        if ($projectId === null || $projectId === '') {
            return null;
        }
        $id = (int) $projectId;
        if ($this->app->projects->find($id) === null) {
            throw new HttpException(404, 'Project not found');
        }
        return $id;
    }

    private function cronInfo(): array
    {
        $key = (string) $this->app->settings->get('agent.cron_key', '');
        if ($key === '') {
            $key = bin2hex(random_bytes(32));
            $this->app->settings->set('agent.cron_key', $key, true);
        }
        $lastSeen = (int) $this->app->settings->get('agent.cron_last_seen', 0);
        return [
            'key' => $key,
            'url' => url('/agent/cron') . (str_contains(url('/agent/cron'), '?') ? '&' : '?') . 'key=' . $key,
            'cli' => 'php ' . dirname(__DIR__, 2) . '/cli/agent-worker.php --max-seconds=50',
            'lastSeen' => $lastSeen > 0 ? gmdate('c', $lastSeen) : null,
        ];
    }

    /** @return string[] */
    private function toolNames(): array
    {
        $names = [];
        foreach ((new \Joseph\Mcp\ToolRegistry($this->app))->allTools() as $tool) {
            if ($tool->agentEnabled()) {
                $names[] = $tool->name();
            }
        }
        sort($names);
        return $names;
    }
}
