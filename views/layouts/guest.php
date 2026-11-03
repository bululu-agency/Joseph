<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($this_title ?? 'Joseph') ?></title>
    <meta name="csrf-token" content="<?= e($csrf ?? '') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/static/app.css')) ?>">
</head>
<body class="guest-body">
    <main class="guest-shell">
        <?= $view_renderer->partial('partials/flash', ['flash_success' => $flash_success ?? null, 'flash_error' => $flash_error ?? null]) ?>
        <?= $content ?>
    </main>
</body>
</html>
