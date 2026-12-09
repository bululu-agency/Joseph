<header class="page-header">
    <h1 class="page-title"><?= e(t('users.title')) ?></h1>
    <a class="btn btn--primary" href="<?= e(url('/admin/users/create')) ?>"><?= e(t('users.new_user')) ?></a>
</header>
<div class="table-card">
    <table class="simple">
        <thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('users.col_email')) ?></th><th><?= e(t('users.col_role')) ?></th><th><?= e(t('users.col_status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><span class="chip"><?= e(['admin' => t('users.role_admin'), 'collaborator' => t('users.role_collaborator'), 'viewer' => t('users.role_viewer')][$u['role']] ?? ucfirst($u['role'])) ?></span></td>
                <td><?= $u['is_active'] ? '<span class="chip"><span class="chip-dot" style="--dot-color:var(--status-green)"></span>' . e(t('common.active')) . '</span>' : '<span class="chip"><span class="chip-dot" style="--dot-color:var(--status-gray)"></span>' . e(t('users.status_disabled')) . '</span>' ?></td>
                <td style="text-align:right">
                    <a href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>" class="btn btn--default btn--sm"><?= e(t('common.edit')) ?></a>
                    <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--ghost btn--sm"><?= e($u['is_active'] ? t('users.disable') : t('users.enable')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
