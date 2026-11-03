<h1>Install Joseph — Database</h1>
<?php if (!empty($error)): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<?php if (!empty($force)): ?><p class="muted">⚠️ Running with <code>?force</code> — existing tables with this prefix will be reused as-is, not recreated.</p><?php endif; ?>
<form method="post" action="install.php?step=2<?= !empty($force) ? '&force=1' : '' ?>">
    <label for="host">Host</label>
    <input type="text" id="host" name="host" value="<?= e($old['host'] ?? 'localhost') ?>">
    <label for="port">Port</label>
    <input type="text" id="port" name="port" value="<?= e((string) ($old['port'] ?? 3306)) ?>">
    <label for="name">Database name</label>
    <input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" required>
    <label for="user">Username</label>
    <input type="text" id="user" name="user" value="<?= e($old['user'] ?? '') ?>" required>
    <label for="pass">Password</label>
    <input type="password" id="pass" name="pass">
    <label for="prefix">Table prefix</label>
    <input type="text" id="prefix" name="prefix" value="<?= e($old['prefix'] ?? 'jp_') ?>">
    <button type="submit">Continue</button>
</form>
