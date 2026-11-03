<div class="board-page">
    <div id="board-root" data-island="Board" data-props="<?= e(json_encode([
        'projectId' => (int) $project['id'],
        'bootstrapUrl' => url('/api/projects/' . $project['id'] . '/board'),
        'apiBase' => url('/'),
        'urlMode' => \Joseph\Core\Config::get('app.url_mode', 'rewrite'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
        <p class="muted">Loading board…</p>
    </div>
</div>
