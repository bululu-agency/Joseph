<?php $body = sprintf(
    '<p>Hi %s,</p><p><strong>%s</strong> assigned you to <strong>%s</strong> in %s (column: %s).</p>%s<p><a href="%s">Open the task</a></p>',
    e($name), e($actor_name), e($task_title), e($project_name), e($column_name),
    $due_date ? '<p>Due: ' . e($due_date) . '</p>' : '',
    e($task_url)
); ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
