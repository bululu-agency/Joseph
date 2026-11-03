<header class="page-header">
    <h1 class="page-title">Users</h1>
    <a class="btn btn--primary" href="<?= e(url('/admin/users/create')) ?>">New user</a>
</header>
<div class="table-card">
    <table class="simple">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><span class="chip"><?= e(ucfirst($u['role'])) ?></span></td>
                <td><?= $u['is_active'] ? '<span class="chip"><span class="chip-dot" style="--dot-color:var(--status-green)"></span>Active</span>' : '<span class="chip"><span class="chip-dot" style="--dot-color:var(--status-gray)"></span>Disabled</span>' ?></td>
                <td style="text-align:right">
                    <a href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>" class="btn btn--default btn--sm">Edit</a>
                    <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--ghost btn--sm"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
