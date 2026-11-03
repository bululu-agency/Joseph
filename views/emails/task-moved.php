<?php $body = sprintf(
    '<p>Hi %s,</p><p><strong>%s</strong> moved <strong>%s</strong> in %s from %s to %s.</p><p><a href="%s">Open the task</a></p>',
    e($name), e($actor_name), e($task_title), e($project_name), e($from_column), e($to_column), e($task_url)
); ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
