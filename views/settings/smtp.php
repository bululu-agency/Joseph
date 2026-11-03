<header class="page-header"><h1 class="page-title">Email (SMTP)</h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/admin/settings/smtp')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="enabled" value="1" <?= $smtp['enabled'] ? 'checked' : '' ?> style="width:auto"> Enable SMTP</label>
            <div class="field"><label for="host" class="field-label">Host</label><input type="text" id="host" name="host" value="<?= e($smtp['host']) ?>" class="input"></div>
            <div class="field"><label for="port" class="field-label">Port</label><input type="number" id="port" name="port" value="<?= e((string) $smtp['port']) ?>" class="input"></div>
            <div class="field">
                <label for="encryption" class="field-label">Encryption</label>
                <select id="encryption" name="encryption" class="input">
                    <?php foreach (['none' => 'None', 'tls' => 'STARTTLS', 'ssl' => 'SSL'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $smtp['encryption'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="username" class="field-label">Username</label><input type="text" id="username" name="username" value="<?= e($smtp['username']) ?>" class="input"></div>
            <div class="field"><label for="password" class="field-label">Password</label><input type="password" id="password" name="password" placeholder="Leave blank to keep existing" class="input"></div>
            <div class="field"><label for="timeout" class="field-label">Timeout (seconds)</label><input type="number" id="timeout" name="timeout" value="<?= e((string) $smtp['timeout']) ?>" class="input"></div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="fallback" value="1" style="width:auto"> Fall back to PHP mail() when SMTP is disabled</label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary">Save</button></div>
    </form>
</div>
<div class="form-card" style="margin-top:20px" id="smtp-test-island" data-island="SmtpSettings" data-props="{}"></div>
