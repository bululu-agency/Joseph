<?= $view_renderer->partial('partials/project-nav', ['project' => $project, 'active' => 'edit']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('projects.edit_title')) ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/projects/' . $project['id'])) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <div class="field"><label for="name" class="field-label"><?= e(t('common.name')) ?></label><input type="text" id="name" name="name" value="<?= e($project['name']) ?>" required class="input"></div>
            <div class="field"><label for="description" class="field-label"><?= e(t('common.description')) ?></label><textarea id="description" name="description" class="input" style="min-height:80px"><?= e($project['description'] ?? '') ?></textarea></div>
            <div class="field"><label for="color" class="field-label"><?= e(t('projects.color')) ?></label><input type="text" id="color" name="color" value="<?= e($project['color']) ?>" class="input"></div>
            <?php if ($project['type'] === 'crm'): ?>
            <div class="field"><label for="currency" class="field-label"><?= e(t('projects.currency')) ?></label><input type="text" id="currency" name="currency" value="<?= e($project['currency']) ?>" maxlength="3" class="input"></div>
            <?php endif; ?>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e(t('common.save')) ?></button></div>
    </form>
</div>
<form method="post" action="<?= e(url('/projects/' . $project['id'] . '/archive')) ?>" style="margin-top:16px">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn--default"><?= $project['is_archived'] ? e(t('projects.unarchive')) : e(t('projects.archive')) ?></button>
</form>
