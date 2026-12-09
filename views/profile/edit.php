<header class="page-header"><h1 class="page-title"><?= e(t('profile.title')) ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/profile')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <div class="field"><label for="name" class="field-label"><?= e(t('profile.name')) ?></label><input type="text" id="name" name="name" value="<?= e($user['name']) ?>" required class="input"></div>
            <div class="field">
                <label for="locale" class="field-label"><?= e(t('profile.language')) ?></label>
                <select id="locale" name="locale" class="input">
                    <option value="" <?= empty($user['locale']) ? 'selected' : '' ?>><?= e(t('profile.language_auto')) ?></option>
                    <?php foreach (\Joseph\Core\I18n::SUPPORTED as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= ($user['locale'] ?? null) === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="timezone" class="field-label"><?= e(t('profile.timezone')) ?></label>
                <input type="text" id="timezone" name="timezone" value="<?= e($user['timezone']) ?>" class="input">
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="notify_email" value="1" <?= $user['notify_email'] ? 'checked' : '' ?> style="width:auto"> <?= e(t('profile.notify_email')) ?></label>
            <hr style="border:none;border-top:1px solid var(--border);margin:4px 0">
            <div class="field"><label for="current_password" class="field-label"><?= e(t('profile.current_password')) ?></label><input type="password" id="current_password" name="current_password" class="input"></div>
            <div class="field"><label for="new_password" class="field-label"><?= e(t('profile.new_password')) ?></label><input type="password" id="new_password" name="new_password" minlength="10" class="input"></div>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e(t('common.save')) ?></button></div>
    </form>
</div>
<p style="margin-top:16px;font-size:13px"><a href="<?= e(url('/profile/agents')) ?>"><?= e(t('profile.agents_link')) ?></a></p>
