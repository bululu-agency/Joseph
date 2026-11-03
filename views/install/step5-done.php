<h1>Joseph is installed 🎉</h1>
<?php if (!empty($alreadyInstalled)): ?>
    <p>Joseph is already installed. Delete <code>config/config.php</code> and <code>storage/.installed</code> to reinstall.</p>
    <p><a href="./">Go to the app</a></p>
<?php else: ?>
    <div class="success">Installation completed successfully.</div>
    <p><strong>For security, delete this installer now.</strong></p>
    <?php if (!empty($unlinked)): ?>
        <p class="success">install.php has been deleted.</p>
    <?php else: ?>
        <form method="post" action="install.php?step=5">
            <input type="hidden" name="delete_self" value="1">
            <button type="submit">Delete install.php now</button>
        </form>
    <?php endif; ?>
    <p style="margin-top:16px"><a href="./">Log in</a></p>
<?php endif; ?>
