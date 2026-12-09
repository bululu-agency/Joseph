<header class="mobile-header">
    <a href="<?= e(url('/projects')) ?>" style="display:flex;align-items:center;height:44px;padding:0 12px;color:var(--text);text-decoration:none;font-weight:500"><?= e(t('common.cancel')) ?></a>
    <h1 style="margin:0;text-align:center;font-size:17px;font-weight:600"><?= e(t('projects.new_title')) ?></h1>
    <span></span>
</header>

<div id="newproject-root" data-island="NewProject" data-props="<?= e(json_encode([
    'action' => url('/projects'),
    'csrf' => $csrf,
    'old' => $old ?? [],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
