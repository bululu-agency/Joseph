<header class="page-header"><h1 class="page-title">General settings</h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/admin/settings')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <div class="field"><label for="app_name" class="field-label">App name</label><input type="text" id="app_name" name="app_name" value="<?= e((string) $settings->get('app.name', 'Joseph')) ?>" class="input"></div>
            <div class="field"><label for="from_name" class="field-label">Email "From" name</label><input type="text" id="from_name" name="from_name" value="<?= e((string) $settings->get('mail.from_name', '')) ?>" class="input"></div>
            <div class="field"><label for="from_email" class="field-label">Email "From" address</label><input type="email" id="from_email" name="from_email" value="<?= e((string) $settings->get('mail.from_email', '')) ?>" class="input"></div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notif_task_assigned" value="1" <?= $settings->get('notifications.task_assigned', true) ? 'checked' : '' ?> style="width:auto"> Email on task assignment</label>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notif_task_moved" value="1" <?= $settings->get('notifications.task_moved', true) ? 'checked' : '' ?> style="width:auto"> Email on task move</label>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notif_comment_added" value="1" <?= $settings->get('notifications.comment_added', true) ? 'checked' : '' ?> style="width:auto"> Email on new comment</label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary">Save</button></div>
    </form>
</div>

<?php if (!empty($migrationStatus)): ?>
<div class="form-card" style="margin-top:20px">
    <div class="form-card__body">
        <h2 style="margin:0;font-size:16px;font-weight:600">System</h2>
        <p style="margin:0;color:var(--text-muted);font-size:13px">Version: <?= e($version ?? 'dev') ?></p>
        <ul style="margin:0;padding-left:18px;font-size:13px;color:var(--text-secondary)">
            <?php foreach ($migrationStatus as $m): ?>
                <li><?= $m['applied'] ? '✅' : '⏳' ?> <?= e($m['version']) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <form method="post" action="<?= e(url('/admin/system/migrate')) ?>" class="form-card__footer">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--default">Run pending migrations</button>
    </form>
</div>
<?php endif; ?>
