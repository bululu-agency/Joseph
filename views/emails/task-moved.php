<?php $body = '<p>' . e(t('emails.greeting', ['name' => $name])) . '</p>'
    . '<p>' . t('emails.task_moved_body', [
        'actor' => e($actor_name ?? t('notifications.someone')),
        'task' => e($task_title),
        'project' => e($project_name),
        'from' => e($from_column),
        'to' => e($to_column),
    ]) . '</p>'
    . '<p><a href="' . e($task_url) . '">' . e(t('emails.open_task')) . '</a></p>'; ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
