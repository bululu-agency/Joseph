<?php
// E-mails e notificações internas. Valores com <strong>/<a> são HTML; os marcadores são escapados antes da substituição.
return [
    'notifications.someone' => 'Alguém',
    'notifications.task_assigned' => '{actor} atribuiu "{task}" a você',
    'notifications.task_moved' => '"{task}" foi movida para {column}',
    'notifications.comment_added' => '{actor} comentou em "{task}"',

    'emails.subject_prefix' => '[Joseph] {subject}',
    'emails.subject_password_reset' => 'Redefina sua senha',
    'emails.subject_welcome' => 'Sua conta em {app}',
    'emails.greeting' => 'Olá, {name},',
    'emails.open_task' => 'Abrir a tarefa',
    'emails.task_assigned_body' => '<strong>{actor}</strong> atribuiu <strong>{task}</strong> a você em {project} (coluna: {column}).',
    'emails.due' => 'Prazo: {date}',
    'emails.task_moved_body' => '<strong>{actor}</strong> moveu <strong>{task}</strong> em {project} de {from} para {to}.',
    'emails.comment_added_body' => '<strong>{actor}</strong> comentou em <strong>{task}</strong>:',
    'emails.password_reset_body' => 'Clique no link abaixo para redefinir sua senha. Ele expira em {minutes} minutos.',
    'emails.password_reset_link' => 'Redefinir sua senha',
    'emails.password_reset_text' => 'Redefina sua senha: {url}',
    'emails.welcome_body' => 'Uma conta foi criada para você em {app}. Clique no link abaixo para definir sua senha.',
    'emails.welcome_link' => 'Definir sua senha',
    'emails.welcome_text' => 'Defina sua senha: {url}',
];
