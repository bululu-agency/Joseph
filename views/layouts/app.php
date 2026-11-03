<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($this_title ?? 'Joseph') ?></title>
    <meta name="csrf-token" content="<?= e($csrf ?? '') ?>">
    <meta name="app-url" content="<?= e(url('/')) ?>">
    <meta name="url-mode" content="<?= e(\Joseph\Core\Config::get('app.url_mode', 'rewrite')) ?>">
    <?php if (!empty($auth)): ?>
        <meta name="current-user-id" content="<?= e((string) $auth['id']) ?>">
        <meta name="current-user-role" content="<?= e($auth['role']) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('/assets/static/app.css')) ?>">
    <?php if (!empty($vite)): ?><?= $vite->tags() ?><?php endif; ?>
</head>
<body>
    <?= $view_renderer->partial('partials/topbar', ['auth' => $auth ?? null]) ?>
    <main class="app-shell">
        <?= $view_renderer->partial('partials/flash', ['flash_success' => $flash_success ?? null, 'flash_error' => $flash_error ?? null]) ?>
        <?= $content ?>
    </main>
</body>
</html>
