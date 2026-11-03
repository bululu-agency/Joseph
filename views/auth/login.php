<div class="guest-brand">
    <span class="sidebar__mark" style="width:36px;height:36px;font-size:18px">J</span>
    <span style="font-weight:600;font-size:20px;letter-spacing:-0.01em">Joseph</span>
</div>
<div class="card-surface" style="padding:28px">
    <h1 style="margin:0 0 20px;font-size:22px;font-weight:600;letter-spacing:-0.02em">Log in</h1>
    <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email" class="field-label">Email</label>
            <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus class="input">
        </div>
        <div class="field">
            <label for="password" class="field-label">Password</label>
            <input type="password" id="password" name="password" required class="input">
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:14px">
            <input type="checkbox" name="remember" value="1" style="width:auto"> Remember me
        </label>
        <button type="submit" class="btn btn--primary" style="width:100%;margin-top:4px">Log in</button>
    </form>
    <p style="margin-top:16px;font-size:13px;color:var(--text-muted)"><a href="<?= e(url('/forgot-password')) ?>">Forgot your password?</a></p>
</div>
