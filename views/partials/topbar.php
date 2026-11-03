<?php /** @var ?array $auth */ ?>
<header class="topbar">
    <a class="topbar__brand" href="<?= e(url('/')) ?>">Joseph</a>
    <nav class="topbar__nav">
        <a href="<?= e(url('/projects')) ?>">Projects</a>
        <?php if ($auth && $auth['role'] === 'admin'): ?>
            <a href="<?= e(url('/admin/users')) ?>">Users</a>
            <a href="<?= e(url('/admin/settings')) ?>">Settings</a>
        <?php endif; ?>
        <a href="<?= e(url('/notifications')) ?>" id="notif-link">Notifications <span id="notif-badge" class="badge" hidden></span></a>
        <a href="<?= e(url('/profile')) ?>"><?= e($auth['name'] ?? '') ?></a>
        <form method="post" action="<?= e(url('/logout')) ?>" style="display:inline">
            <?= csrf_field() ?>
            <button type="submit" class="link-button">Log out</button>
        </form>
    </nav>
</header>
