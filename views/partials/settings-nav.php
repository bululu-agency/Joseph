<?php
/** @var string $active general|smtp|webhooks|api|agent */
$tabs = [
    'general' => ['/admin/settings', t('settings.nav_general')],
    'smtp' => ['/admin/settings/smtp', t('settings.nav_email')],
    'webhooks' => ['/admin/settings/webhooks', t('settings.nav_webhooks')],
    'api' => ['/admin/settings/mcp', t('settings.nav_api')],
    'agent' => ['/admin/settings/agent', t('agent.nav_settings')],
];
?>
<nav class="subnav" aria-label="<?= e(t('settings.nav_aria')) ?>">
    <?php foreach ($tabs as $key => [$path, $label]): ?>
        <a href="<?= e(url($path)) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
