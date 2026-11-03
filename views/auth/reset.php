<div class="card">
    <h1>Reset your password</h1>
    <form method="post" action="<?= e(url('/reset-password')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" minlength="10" required autofocus>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="10" required>
        </div>
        <button type="submit" class="primary" style="width:100%">Reset password</button>
    </form>
</div>
