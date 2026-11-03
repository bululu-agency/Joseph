<h1>Webhook: <?= e($webhook['name']) ?></h1>
<div id="deliveries-root" data-island="WebhookDeliveries" data-props="<?= e(json_encode([
    'webhook' => $webhook,
    'deliveries' => $deliveries,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
