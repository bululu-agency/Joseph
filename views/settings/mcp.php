<h1>Agents (MCP)</h1>
<div class="card" style="max-width:560px">
    <form method="post" action="<?= e(url('/admin/settings/mcp')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label><input type="checkbox" name="enabled" value="1" <?= ($mcpSettings['mcp.enabled'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto;display:inline"> Enable the MCP server</label></div>
        <div class="field"><label><input type="checkbox" name="allow_user_tokens" value="1" <?= ($mcpSettings['mcp.allow_user_tokens'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto;display:inline"> Let non-admin users create their own tokens</label></div>
        <div class="field"><label for="max_token_days">Max token lifetime (days, 0 = unlimited)</label><input type="number" id="max_token_days" name="max_token_days" value="<?= e((string) ($mcpSettings['mcp.max_token_days'] ?? '365')) ?>"></div>
        <div class="field"><label for="rate_limit_per_minute">Rate limit (requests/minute per token)</label><input type="number" id="rate_limit_per_minute" name="rate_limit_per_minute" value="<?= e((string) ($mcpSettings['mcp.rate_limit_per_minute'] ?? '120')) ?>"></div>
        <div class="field"><label for="log_retention_days">Log retention (days)</label><input type="number" id="log_retention_days" name="log_retention_days" value="<?= e((string) ($mcpSettings['mcp.log_retention_days'] ?? '90')) ?>"></div>
        <div class="field"><label><input type="checkbox" name="log_bodies" value="1" <?= ($mcpSettings['mcp.log_bodies'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto;display:inline"> Log request/response bodies (for debugging)</label></div>
        <button type="submit" class="primary">Save</button>
    </form>
</div>
<div class="card" style="margin-top:16px">
    <h2>All tokens</h2>
    <table>
        <thead><tr><th>User</th><th>Name</th><th>Prefix</th><th>Scopes</th><th>Last used</th><th>Requests</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tokens as $t): ?>
            <tr>
                <td><?= e($t['user_name']) ?></td>
                <td><?= e($t['name']) ?></td>
                <td><code><?= e($t['token_prefix']) ?>…</code></td>
                <td><?= e($t['scopes']) ?></td>
                <td><?= e($t['last_used_at'] ?? 'never') ?></td>
                <td><?= e((string) $t['request_count']) ?></td>
                <td><?= $t['revoked_at'] ? 'revoked' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="<?= e(url('/admin/settings/mcp/log')) ?>">View request log</a></p>
</div>
