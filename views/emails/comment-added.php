<?php $body = sprintf(
    '<p>Hi %s,</p><p><strong>%s</strong> commented on <strong>%s</strong>:</p><blockquote>%s</blockquote><p><a href="%s">Open the task</a></p>',
    e($name), e($actor_name), e($task_title), e($comment_excerpt), e($task_url)
); ?>
<?= $view_renderer->partial('emails/layout', ['body' => $body]) ?>
