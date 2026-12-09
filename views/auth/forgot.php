<div class="guest-brand">
    <img src="<?= e(asset('/assets/img/joseph-logo.png')) ?>" alt="" class="brand-logo" width="110" height="100">
    <span class="brand-wordmark brand-wordmark--lg">Joseph</span>
    <span class="brand-tagline"><?= e(t('brand.tagline')) ?></span>
</div>
<div class="card-surface" style="padding:28px">
    <h1 style="margin:0 0 20px;font-size:22px;font-weight:600;letter-spacing:-0.02em"><?= e(t('auth.forgot_title')) ?></h1>
    <form method="post" action="<?= e(url('/forgot-password')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email" class="field-label"><?= e(t('auth.email')) ?></label>
            <input type="email" id="email" name="email" required autofocus class="input">
        </div>
        <button type="submit" class="btn btn--primary" style="width:100%"><?= e(t('auth.send_reset')) ?></button>
    </form>
    <p style="margin-top:16px;font-size:13px;color:var(--text-muted)"><a href="<?= e(url('/login')) ?>"><?= e(t('auth.back_to_login')) ?></a></p>
</div>
