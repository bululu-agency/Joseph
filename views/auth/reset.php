<div class="guest-brand">
    <span class="sidebar__mark" style="width:36px;height:36px;font-size:18px">J</span>
    <span style="font-weight:600;font-size:20px;letter-spacing:-0.01em">Joseph</span>
</div>
<div class="card-surface" style="padding:28px">
    <h1 style="margin:0 0 20px;font-size:22px;font-weight:600;letter-spacing:-0.02em">Reset your password</h1>
    <form method="post" action="<?= e(url('/reset-password')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field">
            <label for="password" class="field-label">New password</label>
            <input type="password" id="password" name="password" minlength="10" required autofocus class="input">
        </div>
        <div class="field">
            <label for="password_confirmation" class="field-label">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="10" required class="input">
        </div>
        <button type="submit" class="btn btn--primary" style="width:100%">Reset password</button>
    </form>
</div>
