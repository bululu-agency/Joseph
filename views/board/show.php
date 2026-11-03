<div id="board-root" data-island="Board" data-props="<?= e(json_encode([
    'projectId' => (int) $board['project']['id'],
    'board' => $board,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
