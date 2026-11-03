<div class="card">
    <h1>Forgot password</h1>
    <form method="post" action="<?= e(url('/forgot-password')) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autofocus>
        </div>
        <button type="submit" class="primary" style="width:100%">Send reset link</button>
    </form>
    <p class="muted" style="margin-top:12px"><a href="<?= e(url('/login')) ?>">Back to login</a></p>
</div>
