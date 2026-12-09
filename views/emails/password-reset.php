<?php $body = '<p>' . e(t('emails.greeting', ['name' => $name])) . '</p>'
    . '<p>' . e(t('emails.password_reset_body', ['minutes' => $expires_minutes])) . '</p>'
    . '<p><a href="' . e($reset_url) . '">' . e(t('emails.password_reset_link')) . '</a></p>'; ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
