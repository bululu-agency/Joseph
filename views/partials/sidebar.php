<?php
/**
 * Desktop sidebar. Hidden via CSS below the mobile breakpoint — see
 * .sidebar in app.css. Pure server-rendered, no JS required.
 *
 * @var ?array $auth
 * @var array $sidebarProjects
 * @var int $unreadCount
 * @var string $activeNav 'home'|'projects'|'users'|'settings'
 * @var ?int $activeProjectId
 */
if ($auth === null) {
    return;
}
?>
<aside class="sidebar">
    <a href="<?= e(url('/')) ?>" class="sidebar__brand" style="text-decoration:none;color:inherit">
        <img src="<?= e(asset('/assets/img/joseph-mark.png')) ?>" alt="" class="brand-logo" width="32" height="32">
        <span class="sidebar__name">Joseph</span>
    </a>

    <button type="button" class="search-trigger" data-search-trigger>
        <?= icon('search', 16) ?>
        <span class="search-trigger__label"><?= e(t('nav.search')) ?></span>
        <span class="search-trigger__kbd">⌘K</span>
    </button>

    <nav aria-label="<?= e(t('nav.main')) ?>" class="navlist">
        <a href="<?= e(url('/')) ?>" class="navlink" <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>>
            <?= icon('home') ?> <?= e(t('nav.home')) ?>
        </a>
        <a href="<?= e(url('/projects')) ?>" class="navlink" <?= $activeNav === 'projects' ? 'aria-current="page"' : '' ?>>
            <?= icon('grid') ?> <?= e(t('nav.projects')) ?>
        </a>
        <?php if ($auth['role'] === 'admin'): ?>
        <a href="<?= e(url('/admin/users')) ?>" class="navlink" <?= $activeNav === 'users' ? 'aria-current="page"' : '' ?>>
            <?= icon('users') ?> <?= e(t('nav.users')) ?>
        </a>
        <a href="<?= e(url('/admin/settings')) ?>" class="navlink" <?= $activeNav === 'settings' ? 'aria-current="page"' : '' ?>>
            <?= icon('settings') ?> <?= e(t('nav.settings')) ?>
        </a>
        <?php endif; ?>
    </nav>

    <?php if (!empty($sidebarProjects)): ?>
    <div style="display:flex;flex-direction:column;gap:4px">
        <p class="sidebar__eyebrow"><?= e(t('nav.projects')) ?></p>
        <?php foreach (array_slice($sidebarProjects, 0, 8) as $p): ?>
            <a href="<?= e(url('/projects/' . $p['id'])) ?>" class="navlink navlink--project" <?= (int) $activeProjectId === (int) $p['id'] ? 'aria-current="page"' : '' ?>>
                <span class="dot" style="background:<?= e($p['color']) ?>"></span>
                <?= e($p['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="sidebar__footer">
        <a href="<?= e(url('/notifications')) ?>" class="navlink">
            <?= icon('bell') ?>
            <span style="flex:1"><?= e(t('nav.notifications')) ?></span>
            <?php if ($unreadCount > 0): ?>
                <span class="dot-alert"></span>
                <span class="sr-only"><?= e(t('nav.unread_count', ['count' => $unreadCount])) ?></span>
            <?php endif; ?>
        </a>
        <div class="sidebar__user">
            <a href="<?= e(url('/profile')) ?>" style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;text-decoration:none;color:inherit">
                <span class="avatar avatar--lg"><?= e(initials($auth['name'])) ?></span>
                <span class="sidebar__user-name"><?= e($auth['name']) ?></span>
            </a>
            <form method="post" action="<?= e(url('/logout')) ?>" style="display:contents">
                <?= csrf_field() ?>
                <button type="submit" class="iconbtn" aria-label="<?= e(t('nav.logout')) ?>"><?= icon('logout', 17) ?></button>
            </form>
        </div>
    </div>
</aside>
