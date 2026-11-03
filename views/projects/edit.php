<h1>Edit project</h1>
<div class="card" style="max-width:480px">
    <form method="post" action="<?= e(url('/projects/' . $project['id'])) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= e($project['name']) ?>" required></div>
        <div class="field"><label for="description">Description</label><textarea id="description" name="description"><?= e($project['description'] ?? '') ?></textarea></div>
        <div class="field"><label for="color">Color</label><input type="text" id="color" name="color" value="<?= e($project['color']) ?>"></div>
        <?php if ($project['type'] === 'crm'): ?>
        <div class="field"><label for="currency">Currency</label><input type="text" id="currency" name="currency" value="<?= e($project['currency']) ?>" maxlength="3"></div>
        <?php endif; ?>
        <button type="submit" class="primary">Save</button>
    </form>
    <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/archive')) ?>" style="margin-top:12px">
        <?= csrf_field() ?>
        <button type="submit"><?= $project['is_archived'] ? 'Unarchive' : 'Archive' ?></button>
    </form>
</div>
