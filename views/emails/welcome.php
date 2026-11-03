<?php $body = sprintf(
    '<p>Hi %s,</p><p>An account was created for you on %s. Click the link below to set your password.</p><p><a href="%s">Set your password</a></p>',
    e($name), e($app_name), e($set_password_url)
); ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
