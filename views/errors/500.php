<div class="card" style="max-width:480px;margin:40px auto;text-align:center;">
    <h1><?= e((string) $status) ?></h1>
    <p class="muted"><?= e($message) ?></p>
    <a class="btn" href="<?= e(url('/')) ?>">Go home</a>
</div>
