<?php
/**
 * Fixed bottom tab bar, mobile only (hidden via CSS at >= 861px).
 * "More" opens /more — a lightweight page listing Users/Settings/
 * Projects/Logout for things that don't fit four tabs.
 *
 * @var string $activeNav
 * @var int $unreadCount
 */
?>
<nav aria-label="Main" class="mobile-tabbar">
    <a href="<?= e(url('/')) ?>" class="tabbar-link" <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>>
        <?= icon('home', 22, 2) ?> Home
    </a>
    <a href="<?= e(url('/projects')) ?>" class="tabbar-link" <?= $activeNav === 'projects' ? 'aria-current="page"' : '' ?>>
        <?= icon('grid', 22, $activeNav === 'projects' ? 2 : 1.8) ?> Projects
    </a>
    <a href="<?= e(url('/notifications')) ?>" class="tabbar-link" <?= $activeNav === 'notifications' ? 'aria-current="page"' : '' ?>>
        <?= icon('bell', 22, 1.8) ?>
        <?php if ($unreadCount > 0): ?><span class="dot-alert"></span><?php endif; ?>
        Inbox
        <?php if ($unreadCount > 0): ?><span class="sr-only">, new notifications</span><?php endif; ?>
    </a>
    <a href="<?= e(url('/more')) ?>" class="tabbar-link" <?= $activeNav === 'more' ? 'aria-current="page"' : '' ?>>
        <?= icon('menu', 22, 1.8) ?> More
    </a>
</nav>
