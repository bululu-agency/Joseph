<?= $view_renderer->partial('partials/settings-nav', ['active' => 'general']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('settings.general_title')) ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/admin/settings')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <div class="field"><label for="app_name" class="field-label"><?= e(t('settings.app_name')) ?></label><input type="text" id="app_name" name="app_name" value="<?= e((string) $settings->get('app.name', 'Joseph')) ?>" class="input"></div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notif_task_assigned" value="1" <?= $settings->get('notifications.task_assigned', true) ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.notif_task_assigned')) ?></label>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notif_task_moved" value="1" <?= $settings->get('notifications.task_moved', true) ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.notif_task_moved')) ?></label>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notif_comment_added" value="1" <?= $settings->get('notifications.comment_added', true) ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.notif_comment_added')) ?></label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e(t('common.save')) ?></button></div>
    </form>
</div>

<?php if (!empty($migrationStatus)): ?>
<div class="form-card" style="margin-top:20px">
    <div class="form-card__body">
        <h2 style="margin:0;font-size:16px;font-weight:600"><?= e(t('settings.system')) ?></h2>
        <p style="margin:0;color:var(--text-muted);font-size:13px"><?= e(t('settings.version', ['version' => $version ?? 'dev'])) ?></p>
        <ul style="margin:0;padding-left:18px;font-size:13px;color:var(--text-secondary)">
            <?php foreach ($migrationStatus as $m): ?>
                <li><?= $m['applied'] ? '✅' : '⏳' ?> <?= e($m['version']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <form method="post" action="<?= e(url('/admin/system/migrate')) ?>" class="form-card__footer">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--default"><?= e(t('settings.run_migrations')) ?></button>
    </form>
</div>
<?php endif; ?>
