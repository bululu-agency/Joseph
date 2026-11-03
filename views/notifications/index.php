<h1>Notifications</h1>
<form method="post" action="<?= e(url('/notifications/read-all')) ?>">
    <?= csrf_field() ?>
    <button type="submit">Mark all as read</button>
</form>
<div class="card" style="margin-top:12px">
    <?php foreach ($notifications as $n): ?>
        <div style="padding:8px 0;border-bottom:1px solid var(--color-border);<?= $n['is_read'] ? 'opacity:.6' : '' ?>">
            <?= e($n['message']) ?>
            <span class="muted"> · <?= e($n['created_at']) ?></span>
            <?php if ($n['project_id']): ?>
                <a href="<?= e(url('/projects/' . $n['project_id'] . ($n['task_id'] ? '?task=' . $n['task_id'] : ''))) ?>">Open</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (empty($notifications)): ?><p class="muted">No notifications yet.</p><?php endif; ?>
</div>
