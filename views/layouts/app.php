<!doctype html>
<html lang="<?= e(locale()) ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($this_title ?? 'Joseph') ?></title>
    <script>window.__I18N__ = <?= json_encode(['locale' => locale(), 'messages' => \Joseph\Core\I18n::jsMessages()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT) ?>;</script>
    <meta name="csrf-token" content="<?= e($csrf ?? '') ?>">
    <meta name="app-url" content="<?= e(url('/')) ?>">
    <meta name="url-mode" content="<?= e(\Joseph\Core\Config::get('app.url_mode', 'rewrite')) ?>">
    <?php if (!empty($auth)): ?>
        <meta name="current-user-id" content="<?= e((string) $auth['id']) ?>">
        <meta name="current-user-role" content="<?= e($auth['role']) ?>">
        <meta name="current-user-name" content="<?= e($auth['name']) ?>">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="<?= e(asset('/assets/img/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&family=Sora:wght@800&display=swap" rel="stylesheet">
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
    <?php if (!empty($agentProjectId)): ?>
        <?= $view_renderer->partial('partials/agent-widget', ['agentProjectId' => $agentProjectId, 'agentProject' => $agentProject ?? []]) ?>
    <?php endif; ?>
</body>
</html>
