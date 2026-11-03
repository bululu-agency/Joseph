<h1>Members of <?= e($project['name']) ?></h1>
<div class="card">
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Role on this project</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= e($m['name']) ?></td>
                <td><?= e($m['email']) ?></td>
                <td><?= e($m['project_role'] ?? $m['global_role']) ?><?= $m['project_role'] === null ? ' (global)' : '' ?></td>
                <td>
                    <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/members/' . $m['id'] . '/remove')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="link-button">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="card" style="margin-top:16px;max-width:480px">
    <h2>Add member</h2>
    <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/members')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="user_id">User</label>
            <select id="user_id" name="user_id">
                <?php foreach ($allUsers as $u): ?>
                    <option value="<?= e((string) $u['id']) ?>"><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="role">Role override (optional)</label>
            <select id="role" name="role">
                <option value="">Use global role</option>
                <option value="collaborator">Collaborator</option>
                <option value="viewer">Viewer</option>
            </select>
        </div>
        <button type="submit" class="primary">Add</button>
    </form>
</div>
