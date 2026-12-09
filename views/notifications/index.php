<header class="page-header">
    <h1 class="page-title"><?= e(t('notifications.title')) ?></h1>
    <form method="post" action="<?= e(url('/notifications/read-all')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--default btn--sm"><?= e(t('notifications.mark_all_read')) ?></button>
    </form>
</header>
<div class="table-card">
    <?php foreach ($notifications as $n): ?>
        <div style="padding:14px 20px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;gap:12px;<?= $n['is_read'] ? 'opacity:.55' : '' ?>">
            <div style="font-size:14px;color:var(--text)">
                <?= e($n['message']) ?>
                <span style="color:var(--text-faint)"> · <?= e($n['created_at']) ?></span>
            </div>
            <?php if ($n['project_id']): ?>
                <a href="<?= e(url('/projects/' . $n['project_id'] . ($n['task_id'] ? '?task=' . $n['task_id'] : ''))) ?>" style="white-space:nowrap"><?= e(t('notifications.open')) ?></a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (empty($notifications)): ?><div style="padding:32px 20px;text-align:center;color:var(--text-muted);font-size:14px"><?= e(t('notifications.empty')) ?></div><?php endif; ?>
</div>
