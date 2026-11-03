<header class="page-header"><h1 class="page-title">Members of <?= e($project['name']) ?></h1></header>
<div class="table-card">
    <table class="simple">
        <thead><tr><th>Name</th><th>Email</th><th>Role on this project</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= e($m['name']) ?></td>
                <td><?= e($m['email']) ?></td>
                <td><?= e($m['project_role'] ?? $m['global_role']) ?><?= $m['project_role'] === null ? ' (global)' : '' ?></td>
                <td style="text-align:right">
                    <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/members/' . $m['id'] . '/remove')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--ghost btn--sm">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="form-card" style="margin-top:20px;max-width:480px">
    <div class="form-card__body">
        <h2 style="margin:0;font-size:16px;font-weight:600">Add member</h2>
        <form method="post" action="<?= e(url('/projects/' . $project['id'] . '/members')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="user_id" class="field-label">User</label>
                <select id="user_id" name="user_id" class="input">
                    <?php foreach ($allUsers as $u): ?>
                        <option value="<?= e((string) $u['id']) ?>"><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="role" class="field-label">Role override (optional)</label>
                <select id="role" name="role" class="input">
                    <option value="">Use global role</option>
                    <option value="collaborator">Collaborator</option>
                    <option value="viewer">Viewer</option>
                </select>
            </div>
            <button type="submit" class="btn btn--primary" style="margin-top:8px">Add</button>
        </form>
    </div>
</div>
