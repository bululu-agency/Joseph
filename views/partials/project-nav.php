<?php
/** @var array $project @var string $active edit|members|webhooks|agent */
$tabs = [
    'board' => ['/projects/' . $project['id'], t('projects.nav_board')],
    'edit' => ['/projects/' . $project['id'] . '/edit', t('projects.nav_settings')],
    'members' => ['/projects/' . $project['id'] . '/members', t('projects.nav_members')],
    'webhooks' => ['/projects/' . $project['id'] . '/webhooks', t('projects.nav_webhooks')],
    'agent' => ['/projects/' . $project['id'] . '/agent', t('agent.nav_project')],
];
?>
<nav class="subnav" aria-label="<?= e(t('projects.nav_aria')) ?>">
    <?php foreach ($tabs as $key => [$path, $label]): ?>
        <a href="<?= e(url($path)) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
