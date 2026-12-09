<header class="mobile-header">
    <div style="display:flex;align-items:center;gap:10px">
        <img src="<?= e(asset('/assets/img/joseph-mark.png')) ?>" alt="" class="brand-logo" width="32" height="32">
        <span style="font-weight:600;font-size:17px;letter-spacing:0.08em;text-transform:uppercase">Joseph</span>
    </div>
    <div style="display:flex;align-items:center;gap:4px">
        <button type="button" class="iconbtn" style="width:44px;height:44px" aria-label="<?= e(t('nav.search')) ?>" data-search-trigger><?= icon('search', 20) ?></button>
        <a href="<?= e(url('/profile')) ?>" style="width:44px;height:44px;display:flex;align-items:center;justify-content:center" aria-label="<?= e(t('dashboard.account', ['name' => $auth['name']])) ?>">
            <span class="avatar avatar--md" style="width:34px;height:34px;font-size:12px"><?= e(initials($auth['name'])) ?></span>
        </a>
    </div>
</header>

<div id="home-root" data-island="Home" data-props="<?= e(json_encode([
    'userName' => $userName,
    'summaries' => $summaries,
    'openTasks' => $openTasks,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"></div>
