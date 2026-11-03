<h1>Install Joseph — Requirements</h1>
<?php foreach ($checks as $label => $ok): ?>
    <div class="check"><span><?= e($label) ?></span><span class="<?= $ok ? 'check--ok' : 'check--fail' ?>"><?= $ok ? '✅' : '❌' ?></span></div>
<?php endforeach; ?>
<h2 style="font-size:14px;margin-top:16px">Optional</h2>
<?php foreach ($optional as $label => $ok): ?>
    <div class="check"><span><?= e($label) ?></span><span class="<?= $ok ? 'check--ok' : 'check--fail' ?>"><?= $ok ? '✅' : '⚠️' ?></span></div>
<?php endforeach; ?>
<p style="margin-top:20px">
    <?php if ($allRequiredPass): ?>
        <a href="install.php?step=2"><button type="button" onclick="location.href='install.php?step=2'">Continue</button></a>
    <?php else: ?>
        <em>Fix the failing requirements above, then reload this page.</em>
    <?php endif; ?>
</p>
