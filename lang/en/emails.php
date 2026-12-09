<?php
// Emails and in-app notifications. Values in <strong>/<a> tags are HTML; placeholders are escaped before substitution.
return [
    'notifications.someone' => 'Someone',
    'notifications.task_assigned' => '{actor} assigned you to "{task}"',
    'notifications.task_moved' => '"{task}" moved to {column}',
    'notifications.comment_added' => '{actor} commented on "{task}"',

    'emails.subject_prefix' => '[Joseph] {subject}',
    'emails.subject_password_reset' => 'Reset your password',
    'emails.subject_welcome' => 'Your account on {app}',
    'emails.greeting' => 'Hi {name},',
    'emails.open_task' => 'Open the task',
    'emails.task_assigned_body' => '<strong>{actor}</strong> assigned you to <strong>{task}</strong> in {project} (column: {column}).',
    'emails.due' => 'Due: {date}',
    'emails.task_moved_body' => '<strong>{actor}</strong> moved <strong>{task}</strong> in {project} from {from} to {to}.',
    'emails.comment_added_body' => '<strong>{actor}</strong> commented on <strong>{task}</strong>:',
    'emails.password_reset_body' => 'Click the link below to reset your password. It expires in {minutes} minutes.',
    'emails.password_reset_link' => 'Reset your password',
    'emails.password_reset_text' => 'Reset your password: {url}',
    'emails.welcome_body' => 'An account was created for you on {app}. Click the link below to set your password.',
    'emails.welcome_link' => 'Set your password',
    'emails.welcome_text' => 'Set your password: {url}',
];
