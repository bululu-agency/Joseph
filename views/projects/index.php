<header class="mobile-header">
    <h1 style="margin:0;font-size:28px;font-weight:600;letter-spacing:-0.03em"><?= e(t('nav.projects')) ?></h1>
    <?php if ($canCreate): ?>
        <a href="<?= e(url('/projects/create')) ?>" aria-label="<?= e(t('projects.new_title')) ?>" class="iconbtn" style="width:44px;height:44px;background:var(--text);color:#fff;border-radius:12px"><?= icon('plus', 20, 2) ?></a>
    <?php endif; ?>
</header>

<div id="projects-root" data-island="ProjectsList" data-props="<?= e(json_encode([
    'rows' => $rows,
    'canCreate' => $canCreate,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
