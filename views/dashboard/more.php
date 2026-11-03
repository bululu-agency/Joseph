<header class="mobile-header">
    <h1 style="margin:0;font-size:28px;font-weight:600;letter-spacing:-0.03em">More</h1>
    <span></span>
</header>

<div style="padding:8px 20px 28px;display:flex;flex-direction:column;gap:20px">
    <div style="display:flex;align-items:center;gap:12px;padding:16px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-2xl)">
        <span class="avatar" style="width:44px;height:44px;font-size:15px"><?= e(initials($auth['name'])) ?></span>
        <div style="display:flex;flex-direction:column;gap:2px;min-width:0">
            <span style="font-weight:600;font-size:16px"><?= e($auth['name']) ?></span>
            <span style="font-size:13px;color:var(--text-muted)"><?= e($auth['email']) ?> · <?= e(ucfirst($auth['role'])) ?></span>
        </div>
    </div>

    <nav style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-2xl);overflow:hidden">
        <a href="<?= e(url('/profile')) ?>" class="more-row"><?= icon('user-circle', 20) ?><span>Profile</span><?= icon('chevron-right', 18) ?></a>
        <a href="<?= e(url('/profile/agents')) ?>" class="more-row"><?= icon('settings', 20) ?><span>Agent access</span><?= icon('chevron-right', 18) ?></a>
        <?php if ($auth['role'] === 'admin'): ?>
        <a href="<?= e(url('/admin/users')) ?>" class="more-row"><?= icon('users', 20) ?><span>Users</span><?= icon('chevron-right', 18) ?></a>
        <a href="<?= e(url('/admin/settings')) ?>" class="more-row"><?= icon('settings', 20) ?><span>Settings</span><?= icon('chevron-right', 18) ?></a>
        <?php endif; ?>
    </nav>

    <form method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--default" style="width:100%;color:var(--danger);border-color:var(--danger-bg)">
            <?= icon('logout', 18) ?> Log out
        </button>
    </form>
</div>

<style>
.more-row { display:flex; align-items:center; gap:12px; height:52px; padding:0 16px; text-decoration:none; color:var(--text); border-bottom:1px solid var(--border-subtle); }
.more-row:last-child { border-bottom:0; }
.more-row span:first-of-type { flex:1; font-weight:500; }
</style>
