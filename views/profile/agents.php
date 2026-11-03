<h1>Agent access</h1>
<?php if (!$mcpEnabled): ?>
    <p class="muted">MCP is not enabled on this server. Ask an admin to enable it under Settings → Agents.</p>
<?php else: ?>
<div id="mcp-tokens-root" data-island="McpTokens" data-props="<?= e(json_encode([
    'tokens' => $tokens,
    'canCreate' => $canCreate,
    'createUrl' => url('/api/mcp-tokens'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
<?php endif; ?>
