<div class="guest-brand">
    <img src="<?= e(asset('/assets/img/joseph-logo.png')) ?>" alt="" class="brand-logo" width="110" height="100">
    <span class="brand-wordmark brand-wordmark--lg">Joseph</span>
    <span class="brand-tagline"><?= e(t('brand.tagline')) ?></span>
</div>
<div class="card-surface" style="padding:28px">
    <h1 style="margin:0 0 20px;font-size:22px;font-weight:600;letter-spacing:-0.02em"><?= e(t('auth.reset_title')) ?></h1>
    <form method="post" action="<?= e(url('/reset-password')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field">
            <label for="password" class="field-label"><?= e(t('auth.new_password')) ?></label>
            <input type="password" id="password" name="password" minlength="10" required autofocus class="input">
        </div>
        <div class="field">
            <label for="password_confirmation" class="field-label"><?= e(t('auth.confirm_password')) ?></label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="10" required class="input">
        </div>
        <button type="submit" class="btn btn--primary" style="width:100%"><?= e(t('auth.reset_button')) ?></button>
    </form>
</div>
