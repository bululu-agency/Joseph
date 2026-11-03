<h1>Webhooks</h1>
<p class="muted">Global webhooks fire for every project. Project-scoped webhooks are managed from each project's page.</p>
<div id="webhooks-root" data-island="WebhookForm" data-props="<?= e(json_encode([
    'webhooks' => $webhooks,
    'createUrl' => url('/admin/settings/webhooks'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
