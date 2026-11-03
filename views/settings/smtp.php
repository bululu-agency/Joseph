<h1>Email (SMTP)</h1>
<div class="card" style="max-width:560px">
    <form method="post" action="<?= e(url('/admin/settings/smtp')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label><input type="checkbox" name="enabled" value="1" <?= $smtp['enabled'] ? 'checked' : '' ?> style="width:auto;display:inline"> Enable SMTP</label></div>
        <div class="field"><label for="host">Host</label><input type="text" id="host" name="host" value="<?= e($smtp['host']) ?>"></div>
        <div class="field"><label for="port">Port</label><input type="number" id="port" name="port" value="<?= e((string) $smtp['port']) ?>"></div>
        <div class="field">
            <label for="encryption">Encryption</label>
            <select id="encryption" name="encryption">
                <?php foreach (['none' => 'None', 'tls' => 'STARTTLS', 'ssl' => 'SSL'] as $val => $label): ?>
                    <option value="<?= $val ?>" <?= $smtp['encryption'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" value="<?= e($smtp['username']) ?>"></div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" placeholder="Leave blank to keep existing"></div>
        <div class="field"><label for="timeout">Timeout (seconds)</label><input type="number" id="timeout" name="timeout" value="<?= e((string) $smtp['timeout']) ?>"></div>
        <div class="field"><label><input type="checkbox" name="fallback" value="1" style="width:auto;display:inline"> Fall back to PHP mail() when SMTP is disabled</label></div>
        <button type="submit" class="primary">Save</button>
    </form>
</div>
<div class="card" style="max-width:560px;margin-top:16px" id="smtp-test-island" data-island="SmtpSettings" data-props="{}"></div>
