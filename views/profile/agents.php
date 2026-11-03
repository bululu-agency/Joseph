<header class="page-header"><h1 class="page-title">Agent access</h1></header>
<?php if (!$mcpEnabled): ?>
    <div class="form-card"><div class="form-card__body"><p style="margin:0;color:var(--text-muted);font-size:14px">MCP is not enabled on this server. Ask an admin to enable it under Settings → Agents.</p></div></div>
<?php else: ?>
<div id="mcp-tokens-root" data-island="McpTokens" data-props="<?= e(json_encode([
    'tokens' => $tokens,
    'canCreate' => $canCreate,
    'createUrl' => url('/api/mcp-tokens'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
<?php endif; ?>
