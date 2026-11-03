<h1>Users</h1>
<p><a class="btn primary" href="<?= e(url('/admin/users/create')) ?>">New user</a></p>
<div class="card">
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['role']) ?></td>
                <td><?= $u['is_active'] ? 'Active' : 'Disabled' ?></td>
                <td>
                    <a href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>">Edit</a>
                    <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="link-button"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
