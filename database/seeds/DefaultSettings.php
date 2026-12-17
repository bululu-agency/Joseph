<?php

declare(strict_types=1);

use Joseph\Core\Database;

/**
 * Inserts default settings rows on install. Returns a closure so the
 * installer can pass in the already-connected Database and the chosen
 * app name/URL.
 */
return static function (Database $db, array $appInfo): void {
    $now = date('Y-m-d H:i:s');

    $defaults = [
        'app.name' => $appInfo['name'] ?? 'Joseph',
        'app.url' => $appInfo['url'] ?? '',
        'mail.from_name' => $appInfo['name'] ?? 'Joseph',
        'mail.from_email' => '',
        'mail.fallback_to_php_mail' => '0',
        'smtp.enabled' => '0',
        'smtp.host' => '',
        'smtp.port' => '587',
        'smtp.encryption' => 'tls',
        'smtp.username' => '',
        'smtp.password' => '',
        'smtp.timeout' => '10',
        'notifications.task_assigned' => '1',
        'notifications.task_moved' => '1',
        'notifications.comment_added' => '1',
        'webhooks.enabled' => '1',
        'webhooks.timeout' => '5',
        'mcp.enabled' => '0',
        'mcp.allow_user_tokens' => '0',
        'mcp.default_scopes' => 'read,write',
        'mcp.max_token_days' => '365',
        'mcp.rate_limit_per_minute' => '120',
        'mcp.log_retention_days' => '90',
        'mcp.log_bodies' => '0',
        'mcp.daily_digest' => '0',
        'agent.enabled' => '0',
        'agent.inline_worker' => 'auto',
        'agent.tick_budget_sec' => '25',
        'agent.sse_enabled' => '0',
        'agent.cron_key' => bin2hex(random_bytes(32)),
        'agent.max_retries' => '3',
        'agent.max_active_runs_per_user' => '3',
        'agent.global_monthly_token_limit' => '0',
        'agent.context_token_limit' => '120000',
        'agent.tool_result_max_chars' => '20000',
        'agent.mcp_cache_ttl' => '86400',
        'agent.retention_days' => '180',
    ];

    foreach ($defaults as $key => $value) {
        $exists = $db->fetchColumn('SELECT COUNT(*) FROM ' . $db->table('settings') . ' WHERE `key` = :k', ['k' => $key]);
        if ((int) $exists === 0) {
            $isSecret = in_array($key, ['smtp.password', 'agent.cron_key'], true);
            $db->insert('settings', [
                'key' => $key,
                'value' => $value,
                'is_secret' => $isSecret ? 1 : 0,
                'updated_at' => $now,
            ]);
        }
    }
};
