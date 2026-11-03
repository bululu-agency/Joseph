<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($this_title ?? 'Joseph') ?></title>
    <meta name="csrf-token" content="<?= e($csrf ?? '') ?>">
    <meta name="app-url" content="<?= e(url('/')) ?>">
    <meta name="url-mode" content="<?= e(\Joseph\Core\Config::get('app.url_mode', 'rewrite')) ?>">
    <?php if (!empty($auth)): ?>
        <meta name="current-user-id" content="<?= e((string) $auth['id']) ?>">
        <meta name="current-user-role" content="<?= e($auth['role']) ?>">
        <meta name="current-user-name" content="<?= e($auth['name']) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/static/app.css')) ?>">
    <?php if (!empty($vite)): ?><?= $vite->tags() ?><?php endif; ?>
</head>
<body>
    <div class="shell">
        <?= $view_renderer->partial('partials/sidebar', [
            'auth' => $auth ?? null,
            'sidebarProjects' => $sidebarProjects ?? [],
            'unreadCount' => $unreadCount ?? 0,
            'activeNav' => $activeNav ?? 'home',
            'activeProjectId' => $activeProjectId ?? null,
        ]) ?>

        <div class="app-main <?= !empty($mainBoardLayout) ? 'app-main--board' : '' ?> mobile-content">
            <?= $view_renderer->partial('partials/flash', ['flash_success' => $flash_success ?? null, 'flash_error' => $flash_error ?? null]) ?>
            <?= $content ?>
        </div>

        <?= $view_renderer->partial('partials/mobile-tabbar', [
            'activeNav' => $activeNav ?? 'home',
            'unreadCount' => $unreadCount ?? 0,
        ]) ?>
    </div>
</body>
</html>
