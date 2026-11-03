<?php $body = sprintf(
    '<p>Hi %s,</p><p>Click the link below to reset your password. It expires in %d minutes.</p><p><a href="%s">Reset your password</a></p>',
    e($name), $expires_minutes, e($reset_url)
); ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
