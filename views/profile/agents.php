<header class="page-header"><h1 class="page-title"><?= e(t('agents.title')) ?></h1></header>
<?php if (!$mcpEnabled): ?>
    <div class="form-card"><div class="form-card__body"><p style="margin:0;color:var(--text-muted);font-size:14px"><?= e(t('agents.disabled')) ?></p></div></div>
<?php else: ?>
<div id="api-tokens-root" data-island="ApiTokens" data-props="<?= e(json_encode($tokenIsland, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
<?php endif; ?>
