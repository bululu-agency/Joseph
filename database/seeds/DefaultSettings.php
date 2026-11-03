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
    ];

    foreach ($defaults as $key => $value) {
        $exists = $db->fetchColumn('SELECT COUNT(*) FROM ' . $db->table('settings') . ' WHERE `key` = :k', ['k' => $key]);
        if ((int) $exists === 0) {
            $isSecret = $key === 'smtp.password';
            $db->insert('settings', [
                'key' => $key,
                'value' => $value,
                'is_secret' => $isSecret ? 1 : 0,
                'updated_at' => $now,
            ]);
        }
    }
};
