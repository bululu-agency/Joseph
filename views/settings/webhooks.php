<?= $view_renderer->partial('partials/settings-nav', ['active' => 'webhooks']) ?>
<header class="page-header"><h1 class="page-title"><?= e(t('settings.webhooks_title')) ?></h1></header>
<div id="webhooks-root" data-island="WebhookManager" data-props="<?= e(json_encode($island, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
<p class="muted-note"><?= e(t('settings.webhooks_note_before')) ?> <strong><?= e(t('settings.webhooks_note_tab')) ?></strong><?= e(t('settings.webhooks_note_after')) ?></p>

<div class="form-card" style="margin-top:28px">
    <form method="post" action="<?= e(url('/admin/settings/webhooks/options')) ?>">
        <?= csrf_field() ?>
        <div class="form-card__body">
            <label style="display:flex;align-items:center;gap:8px;font-size:14px"><input type="checkbox" name="enabled" value="1" <?= $options['enabled'] ? 'checked' : '' ?> style="width:auto"> <?= e(t('settings.webhooks_master')) ?></label>
            <label style="display:flex;align-items:flex-start;gap:8px;font-size:14px"><input type="checkbox" name="allow_private" value="1" <?= $options['allow_private'] ? 'checked' : '' ?> style="width:auto;margin-top:3px"> <span><?= e(t('settings.webhooks_private')) ?><br><small style="color:var(--text-muted)"><?= e(t('settings.webhooks_private_help')) ?></small></span></label>
        </div>
        <div class="form-card__footer"><button type="submit" class="btn btn--primary"><?= e(t('common.save')) ?></button></div>
    </form>
</div>
