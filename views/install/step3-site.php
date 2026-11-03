<h1>Install Joseph — Site settings</h1>
<form method="post" action="install.php?step=3">
    <label for="name">Site name</label>
    <input type="text" id="name" name="name" value="Joseph">
    <label for="url">Site URL</label>
    <input type="text" id="url" name="url" value="<?= e($detectedUrl) ?>">
    <label for="timezone">Default timezone</label>
    <select id="timezone" name="timezone">
        <?php foreach (['UTC', 'America/New_York', 'America/Los_Angeles', 'Europe/London', 'Europe/Madrid', 'Asia/Tokyo'] as $tz): ?>
            <option value="<?= $tz ?>" <?= $tz === 'UTC' ? 'selected' : '' ?>><?= $tz ?></option>
        <?php endforeach; ?>
    </select>
    <label for="url_mode">URL mode (detected)</label>
    <select id="url_mode" name="url_mode">
        <option value="rewrite" <?= $urlMode === 'rewrite' ? 'selected' : '' ?>>Pretty URLs (mod_rewrite)</option>
        <option value="query" <?= $urlMode === 'query' ? 'selected' : '' ?>>Query string (no mod_rewrite)</option>
    </select>
    <button type="submit">Continue</button>
</form>
