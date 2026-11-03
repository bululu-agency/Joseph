<h1>General settings</h1>
<div class="card" style="max-width:560px">
    <form method="post" action="<?= e(url('/admin/settings')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="app_name">App name</label><input type="text" id="app_name" name="app_name" value="<?= e((string) $settings->get('app.name', 'Joseph')) ?>"></div>
        <div class="field"><label for="from_name">Email "From" name</label><input type="text" id="from_name" name="from_name" value="<?= e((string) $settings->get('mail.from_name', '')) ?>"></div>
        <div class="field"><label for="from_email">Email "From" address</label><input type="email" id="from_email" name="from_email" value="<?= e((string) $settings->get('mail.from_email', '')) ?>"></div>
        <div class="field"><label><input type="checkbox" name="notif_task_assigned" value="1" <?= $settings->get('notifications.task_assigned', true) ? 'checked' : '' ?> style="width:auto;display:inline"> Email on task assignment</label></div>
        <div class="field"><label><input type="checkbox" name="notif_task_moved" value="1" <?= $settings->get('notifications.task_moved', true) ? 'checked' : '' ?> style="width:auto;display:inline"> Email on task move</label></div>
        <div class="field"><label><input type="checkbox" name="notif_comment_added" value="1" <?= $settings->get('notifications.comment_added', true) ? 'checked' : '' ?> style="width:auto;display:inline"> Email on new comment</label></div>
        <button type="submit" class="primary">Save</button>
    </form>
</div>

<?php if (!empty($migrationStatus)): ?>
<div class="card" style="max-width:560px;margin-top:16px">
    <h2>System</h2>
    <p class="muted">Version: <?= e($version ?? 'dev') ?></p>
    <ul>
        <?php foreach ($migrationStatus as $m): ?>
            <li><?= $m['applied'] ? '✅' : '⏳' ?> <?= e($m['version']) ?></li>
        <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= e(url('/admin/system/migrate')) ?>">
        <?= csrf_field() ?>
        <button type="submit">Run pending migrations</button>
    </form>
</div>
<?php endif; ?>
