<?= $view_renderer->partial('partials/settings-nav', ['active' => 'api']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('settings.api_title')) ?></h1></header>
<div class="form-card">
    <form method="post" action="<?= e(url('/admin/settings/mcp')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="enabled" value="1" <?= ($mcpSettings['mcp.enabled'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.api_enable')) ?></label>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="allow_user_tokens" value="1" <?= ($mcpSettings['mcp.allow_user_tokens'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.api_user_tokens')) ?></label>
            <div class="field"><label for="max_token_days" class="field-label"><?= e(t('settings.api_max_days')) ?></label><input type="number" id="max_token_days" name="max_token_days" value="<?= e((string) ($mcpSettings['mcp.max_token_days'] ?? '365')) ?>" class="input"></div>
            <div class="field"><label for="rate_limit_per_minute" class="field-label"><?= e(t('settings.api_rate_limit')) ?></label><input type="number" id="rate_limit_per_minute" name="rate_limit_per_minute" value="<?= e((string) ($mcpSettings['mcp.rate_limit_per_minute'] ?? '120')) ?>" class="input"></div>
            <div class="field"><label for="log_retention_days" class="field-label"><?= e(t('settings.api_log_retention')) ?></label><input type="number" id="log_retention_days" name="log_retention_days" value="<?= e((string) ($mcpSettings['mcp.log_retention_days'] ?? '90')) ?>" class="input"></div>
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="log_bodies" value="1" <?= ($mcpSettings['mcp.log_bodies'] ?? '0') === '1' ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.api_log_bodies')) ?></label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e(t('common.save')) ?></button></div>
    </form>
</div>
<h2 style="margin:32px 0 12px;font-size:18px;font-weight:600"><?= e(t('settings.api_tokens')) ?></h2>
<div id="api-tokens-root" data-island="ApiTokens" data-props="<?= e(json_encode($tokenIsland, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
<p class="muted-note"><a href="<?= e(url('/api/docs')) ?>"><?= e(t('settings.api_docs')) ?></a> · <a href="<?= e(url('/admin/settings/mcp/log')) ?>"><?= e(t('settings.api_log_link')) ?></a></p>
