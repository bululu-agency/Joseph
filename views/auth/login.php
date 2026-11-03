<div class="card">
    <h1>Log in</h1>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="field">
            <label><input type="checkbox" name="remember" value="1" style="width:auto;display:inline"> Remember me</label>
        </div>
        <button type="submit" class="primary" style="width:100%">Log in</button>
    </form>
    <p class="muted" style="margin-top:12px"><a href="<?= e(url('/forgot-password')) ?>">Forgot your password?</a></p>
</div>
