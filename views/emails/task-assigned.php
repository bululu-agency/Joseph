<?php $body = '<p>' . e(t('emails.greeting', ['name' => $name])) . '</p>'
    . '<p>' . t('emails.task_assigned_body', [
        'actor' => e($actor_name ?? t('notifications.someone')),
        'task' => e($task_title),
        'project' => e($project_name),
        'column' => e($column_name),
    ]) . '</p>'
    . ($due_date ? '<p>' . e(t('emails.due', ['date' => $due_date])) . '</p>' : '')
    . '<p><a href="' . e($task_url) . '">' . e(t('emails.open_task')) . '</a></p>'; ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
