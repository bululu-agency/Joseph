<header class="page-header"><h1 class="page-title">Agents (MCP)</h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/admin/settings/mcp')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="enabled" value="1" <?= ($mcpSettings['mcp.enabled'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto"> Enable the MCP server</label>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="allow_user_tokens" value="1" <?= ($mcpSettings['mcp.allow_user_tokens'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto"> Let non-admin users create their own tokens</label>
            <div class="field"><label for="max_token_days" class="field-label">Max token lifetime (days, 0 = unlimited)</label><input type="number" id="max_token_days" name="max_token_days" value="<?= e((string) ($mcpSettings['mcp.max_token_days'] ?? '365')) ?>" class="input"></div>
            <div class="field"><label for="rate_limit_per_minute" class="field-label">Rate limit (requests/minute per token)</label><input type="number" id="rate_limit_per_minute" name="rate_limit_per_minute" value="<?= e((string) ($mcpSettings['mcp.rate_limit_per_minute'] ?? '120')) ?>" class="input"></div>
            <div class="field"><label for="log_retention_days" class="field-label">Log retention (days)</label><input type="number" id="log_retention_days" name="log_retention_days" value="<?= e((string) ($mcpSettings['mcp.log_retention_days'] ?? '90')) ?>" class="input"></div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="log_bodies" value="1" <?= ($mcpSettings['mcp.log_bodies'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto"> Log request/response bodies (for debugging)</label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary">Save</button></div>
    </form>
</div>
<div class="table-card" style="margin-top:20px">
    <table class="simple">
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
                <td><?= $t['revoked_at'] ? '<span class="chip">revoked</span>' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div style="padding:14px 20px"><a href="<?= e(url('/admin/settings/mcp/log')) ?>">View request log →</a></div>
</div>
