<?php /** @var ?string $flash_success @var ?string $flash_error */ ?>
<?php if (!empty($flash_success)): ?>
    <div class="flash flash--success"><?= e($flash_success) ?></div>
<?php endif; ?>
<?php if (!empty($flash_error)): ?>
    <div class="flash flash--error"><?= e($flash_error) ?></div>
<?php endif; ?>
