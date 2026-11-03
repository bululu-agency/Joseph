<header class="page-header"><h1 class="page-title"><?= $user ? 'Edit user' : 'New user' ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e($user ? url('/admin/users/' . $user['id']) : url('/admin/users')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <div class="field"><label for="name" class="field-label">Name</label><input type="text" id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required class="input"></div>
            <?php if (!$user): ?>
            <div class="field"><label for="email" class="field-label">Email</label><input type="email" id="email" name="email" required class="input"></div>
            <?php endif; ?>
            <div class="field">
                <label for="role" class="field-label">Role</label>
                <select id="role" name="role" class="input">
                    <?php foreach (['admin', 'collaborator', 'viewer'] as $r): ?>
                        <option value="<?= $r ?>" <?= ($user['role'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= $user ? 'Save' : 'Create user' ?></button></div>
    </form>
</div>
