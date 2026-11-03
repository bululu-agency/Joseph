<header class="page-header"><h1 class="page-title">Agent request log</h1></header>
<div class="table-card">
    <table class="simple">
        <thead><tr><th>Time</th><th>User</th><th>Method</th><th>Tool</th><th>Outcome</th><th>ms</th></tr></thead>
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
