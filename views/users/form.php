<header class="page-header"><h1 class="page-title"><?= e($user ? t('users.edit_title') : t('users.new_user')) ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e($user ? url('/admin/users/' . $user['id']) : url('/admin/users')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <div class="field"><label for="name" class="field-label"><?= e(t('common.name')) ?></label><input type="text" id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required class="input"></div>
            <?php if (!$user): ?>
            <div class="field"><label for="email" class="field-label"><?= e(t('auth.email')) ?></label><input type="email" id="email" name="email" required class="input"></div>
            <?php endif; ?>
            <div class="field">
                <label for="role" class="field-label"><?= e(t('users.col_role')) ?></label>
                <select id="role" name="role" class="input">
                    <?php foreach (['admin', 'collaborator', 'viewer'] as $r): ?>
                        <option value="<?= $r ?>" <?= ($user['role'] ?? '') === $r ? 'selected' : '' ?>><?= e(['admin' => t('users.role_admin'), 'collaborator' => t('users.role_collaborator'), 'viewer' => t('users.role_viewer')][$r]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e($user ? t('common.save') : t('users.create_user')) ?></button></div>
    </form>
</div>
