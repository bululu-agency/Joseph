<?= $view_renderer->partial('partials/project-nav', ['project' => $project, 'active' => 'members']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('projects.members_title', ['name' => $project['name']])) ?></h1></header>
<div class="table-card">
    <table class="simple">
        <thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('projects.col_email')) ?></th><th><?= e(t('projects.col_role')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= e($m['name']) ?></td>
                <td><?= e($m['email']) ?></td>
                <td><?= e(['admin' => t('users.role_admin'), 'collaborator' => t('users.role_collaborator'), 'viewer' => t('users.role_viewer')][$m['project_role'] ?? $m['global_role']] ?? ($m['project_role'] ?? $m['global_role'])) ?><?= $m['project_role'] === null ? ' ' . e(t('projects.global_suffix')) : '' ?></td>
                <td style="text-align:right">
                    <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/members/' . $m['id'] . '/remove')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--ghost btn--sm"><?= e(t('common.remove')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="form-card" style="margin-top:20px;max-width:480px">
    <div class="form-card__body">
        <h2 style="margin:0;font-size:16px;font-weight:600"><?= e(t('projects.add_member')) ?></h2>
        <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/members')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="user_id" class="field-label"><?= e(t('projects.user')) ?></label>
                <select id="user_id" name="user_id" class="input">
                    <?php foreach ($allUsers as $u): ?>
                        <option value="<?= e((string) $u['id']) ?>"><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="role" class="field-label"><?= e(t('projects.role_override')) ?></label>
                <select id="role" name="role" class="input">
                    <option value=""><?= e(t('projects.use_global_role')) ?></option>
                    <option value="collaborator"><?= e(t('users.role_collaborator')) ?></option>
                    <option value="viewer"><?= e(t('users.role_viewer')) ?></option>
                </select>
            </div>
            <button type="submit" class="btn btn--primary" style="margin-top:8px"><?= e(t('common.add')) ?></button>
        </form>
    </div>
</div>
