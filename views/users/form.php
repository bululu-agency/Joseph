<h1><?= $user ? 'Edit user' : 'New user' ?></h1>
<div class="card" style="max-width:480px">
    <form method="post" action="<?= e($user ? url('/admin/users/' . $user['id']) : url('/admin/users')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required></div>
        <?php if (!$user): ?>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required></div>
        <?php endif; ?>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role">
                <?php foreach (['admin', 'collaborator', 'viewer'] as $r): ?>
                    <option value="<?= $r ?>" <?= ($user['role'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="primary"><?= $user ? 'Save' : 'Create user' ?></button>
    </form>
</div>
