<h1>Install Joseph — Admin account</h1>
<?php if (!empty($error)): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="install.php?step=4">
    <label for="name">Name</label>
    <input type="text" id="name" name="name" required>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required>
    <label for="password">Password (min 10 characters)</label>
    <input type="password" id="password" name="password" minlength="10" required>
    <label for="password_confirmation">Confirm password</label>
    <input type="password" id="password_confirmation" name="password_confirmation" minlength="10" required>
    <button type="submit">Install Joseph</button>
</form>
