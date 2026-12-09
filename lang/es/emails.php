<?php
// Correos y notificaciones internas. Los valores con <strong>/<a> son HTML; los marcadores se escapan antes de sustituirse.
return [
    'notifications.someone' => 'Alguien',
    'notifications.task_assigned' => '{actor} te asignó "{task}"',
    'notifications.task_moved' => '"{task}" se movió a {column}',
    'notifications.comment_added' => '{actor} comentó en "{task}"',

    'emails.subject_prefix' => '[Joseph] {subject}',
    'emails.subject_password_reset' => 'Restablece tu contraseña',
    'emails.subject_welcome' => 'Tu cuenta en {app}',
    'emails.greeting' => 'Hola {name}:',
    'emails.open_task' => 'Abrir la tarea',
    'emails.task_assigned_body' => '<strong>{actor}</strong> te asignó <strong>{task}</strong> en {project} (columna: {column}).',
    'emails.due' => 'Vence: {date}',
    'emails.task_moved_body' => '<strong>{actor}</strong> movió <strong>{task}</strong> en {project} de {from} a {to}.',
    'emails.comment_added_body' => '<strong>{actor}</strong> comentó en <strong>{task}</strong>:',
    'emails.password_reset_body' => 'Haz clic en el enlace de abajo para restablecer tu contraseña. Caduca en {minutes} minutos.',
    'emails.password_reset_link' => 'Restablecer tu contraseña',
    'emails.password_reset_text' => 'Restablece tu contraseña: {url}',
    'emails.welcome_body' => 'Se creó una cuenta para ti en {app}. Haz clic en el enlace de abajo para definir tu contraseña.',
    'emails.welcome_link' => 'Definir tu contraseña',
    'emails.welcome_text' => 'Define tu contraseña: {url}',
];
