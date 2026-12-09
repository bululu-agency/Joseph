<?= $view_renderer->partial('partials/settings-nav', ['active' => 'smtp']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('settings.smtp_title')) ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/admin/settings/smtp')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="enabled" value="1" <?= $smtp['enabled'] ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.smtp_enable')) ?></label>
            <div class="field"><label for="host" class="field-label"><?= e(t('settings.smtp_host')) ?></label><input type="text" id="host" name="host" value="<?= e($smtp['host']) ?>" class="input"></div>
            <div class="field"><label for="port" class="field-label"><?= e(t('settings.smtp_port')) ?></label><input type="number" id="port" name="port" value="<?= e((string) $smtp['port']) ?>" class="input"></div>
            <div class="field">
                <label for="encryption" class="field-label"><?= e(t('settings.smtp_encryption')) ?></label>
                <select id="encryption" name="encryption" class="input">
                    <?php foreach (['none' => t('settings.smtp_enc_none'), 'tls' => 'STARTTLS', 'ssl' => 'SSL'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $smtp['encryption'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="username" class="field-label"><?= e(t('settings.smtp_username')) ?></label><input type="text" id="username" name="username" value="<?= e($smtp['username']) ?>" class="input"></div>
            <div class="field"><label for="password" class="field-label"><?= e(t('settings.smtp_password')) ?></label><input type="password" id="password" name="password" placeholder="<?= e(t('settings.smtp_password_placeholder')) ?>" class="input"></div>
            <div class="field"><label for="timeout" class="field-label"><?= e(t('settings.smtp_timeout')) ?></label><input type="number" id="timeout" name="timeout" value="<?= e((string) $smtp['timeout']) ?>" class="input"></div>
            <div class="field"><label for="from_name" class="field-label"><?= e(t('settings.from_name')) ?></label><input type="text" id="from_name" name="from_name" value="<?= e($smtp['from_name']) ?>" class="input"></div>
            <div class="field"><label for="from_email" class="field-label"><?= e(t('settings.from_email')) ?></label><input type="email" id="from_email" name="from_email" value="<?= e($smtp['from_email']) ?>" class="input" required></div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="fallback" value="1" <?= $settings_fallback ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.smtp_fallback')) ?></label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e(t('common.save')) ?></button></div>
    </form>
</div>
<div class="form-card" style="margin-top:20px" id="smtp-test-island" data-island="SmtpSettings" data-props="{}"></div>
