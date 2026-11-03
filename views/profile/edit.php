<h1>Profile</h1>
<div class="card" style="max-width:480px">
    <form method="post" action="<?= e(url('/profile')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= e($user['name']) ?>" required></div>
        <div class="field">
            <label for="timezone">Timezone</label>
            <input type="text" id="timezone" name="timezone" value="<?= e($user['timezone']) ?>">
        </div>
        <div class="field"><label><input type="checkbox" name="notify_email" value="1" <?= $user['notify_email'] ? 'checked' : '' ?> style="width:auto;display:inline"> Receive email notifications</label></div>
        <hr>
        <div class="field"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password"></div>
        <div class="field"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" minlength="10"></div>
        <button type="submit" class="primary">Save</button>
    </form>
</div>
<p><a href="<?= e(url('/profile/agents')) ?>">Manage agent access tokens →</a></p>
