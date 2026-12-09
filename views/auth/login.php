<div class="guest-brand">
    <img src="<?= e(asset('/assets/img/joseph-logo.png')) ?>" alt="" class="brand-logo" width="110" height="100">
    <span class="brand-wordmark brand-wordmark--lg">Joseph</span>
    <span class="brand-tagline"><?= e(t('brand.tagline')) ?></span>
</div>
<div class="card-surface" style="padding:28px">
    <h1 style="margin:0 0 20px;font-size:22px;font-weight:600;letter-spacing:-0.02em"><?= e(t('auth.login_title')) ?></h1>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email" class="field-label"><?= e(t('auth.email')) ?></label>
            <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus class="input">
        </div>
        <div class="field">
            <label for="password" class="field-label"><?= e(t('auth.password')) ?></label>
            <input type="password" id="password" name="password" required class="input">
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:14px">
            <input type="checkbox" name="remember" value="1" style="width:auto"> <?= e(t('auth.remember')) ?>
        </label>
        <button type="submit" class="btn btn--primary" style="width:100%;margin-top:4px"><?= e(t('auth.login_title')) ?></button>
    </form>
    <p style="margin-top:16px;font-size:13px;color:var(--text-muted)"><a href="<?= e(url('/forgot-password')) ?>"><?= e(t('auth.forgot_link')) ?></a></p>
</div>
