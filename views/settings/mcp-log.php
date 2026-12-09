<?= $view_renderer->partial('partials/settings-nav', ['active' => 'api']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('settings.mcp_log_title')) ?></h1></header>
<div class="table-card">
    <table class="simple">
        <thead><tr><th><?= e(t('settings.mcp_log_time')) ?></th><th><?= e(t('settings.mcp_log_user')) ?></th><th><?= e(t('settings.mcp_log_method')) ?></th><th><?= e(t('settings.mcp_log_tool')) ?></th><th><?= e(t('settings.mcp_log_outcome')) ?></th><th>ms</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['created_at']) ?></td>
                <td><?= e($r['user_name'] ?? '—') ?></td>
                <td><?= e($r['method']) ?></td>
                <td><?= e($r['tool_name'] ?? '') ?></td>
                <td><?= e($r['outcome']) ?></td>
                <td><?= e((string) $r['duration_ms']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
