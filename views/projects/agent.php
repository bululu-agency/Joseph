<?= $view_renderer->partial('partials/project-nav', ['project' => $project, 'active' => 'agent']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('agent.project_title', ['name' => $project['name']])) ?></h1></header>
<div data-island="AgentProjectSettings" data-props="<?= e(json_encode(['projectId' => (int) $project['id']])) ?>"></div>
