<?= $view_renderer->partial('partials/project-nav', ['project' => $project, 'active' => 'webhooks']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('projects.webhooks_title', ['name' => $project['name']])) ?></h1></header>
<div id="webhooks-root" data-island="WebhookManager" data-props="<?= e(json_encode($island, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
