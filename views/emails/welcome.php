<?php $body = '<p>' . e(t('emails.greeting', ['name' => $name])) . '</p>'
    . '<p>' . e(t('emails.welcome_body', ['app' => $app_name])) . '</p>'
    . '<p><a href="' . e($set_password_url) . '">' . e(t('emails.welcome_link')) . '</a></p>'; ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
