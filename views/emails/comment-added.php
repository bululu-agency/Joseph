<?php $body = '<p>' . e(t('emails.greeting', ['name' => $name])) . '</p>'
    . '<p>' . t('emails.comment_added_body', ['actor' => e($actor_name ?? t('notifications.someone')), 'task' => e($task_title)]) . '</p>'
    . '<blockquote>' . e($comment_excerpt) . '</blockquote>'
    . '<p><a href="' . e($task_url) . '">' . e(t('emails.open_task')) . '</a></p>'; ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
