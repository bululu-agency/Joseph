<?php
// Controller, service and validator messages shown to users.
return [
    // Validator
    'validation.failed' => 'Validation failed',
    'validation.required' => '{field} is required.',
    'validation.email' => '{field} must be a valid email address.',
    'validation.max' => '{field} must be at most {max} characters.',
    'validation.min' => '{field} must be at least {min}.',
    'validation.in' => '{field} must be one of: {values}.',
    'validation.hex_color' => '{field} must be a hex color like #3B82F6.',
    'validation.date' => '{field} must be a valid date.',
    'validation.int' => '{field} must be a whole number.',
    'validation.invalid' => '{field} is invalid.',
    'validation.field.name' => 'Name',
    'validation.field.title' => 'Title',
    'validation.field.description' => 'Description',
    'validation.field.color' => 'Color',
    'validation.field.currency' => 'Currency',
    'validation.field.type' => 'Type',
    'validation.field.role' => 'Role',
    'validation.field.email' => 'Email',
    'validation.field.password' => 'Password',
    'validation.field.wip_limit' => 'WIP limit',
    'validation.field.wip_mode' => 'WIP mode',
    'validation.field.priority' => 'Priority',
    'validation.field.due_date' => 'Due date',
    'validation.field.deal_value' => 'Deal value',
    'validation.field.probability' => 'Probability',
    'validation.field.category' => 'Category',

    // Settings
    'settings.saved' => 'Settings saved.',
    'settings.smtp_saved' => 'SMTP settings saved.',
    'settings.test_email_required' => 'Enter an email address to send the test to.',
    'settings.mcp_saved' => 'Agent (MCP) settings saved.',
    'settings.migrate_none' => 'Nothing to migrate.',
    'settings.migrate_applied' => 'Applied {count} migration.|Applied {count} migrations.',

    // Auth
    'auth.invalid_input' => 'Please enter a valid email and password.',
    'auth.bad_credentials' => 'Those credentials do not match an active account, or you have tried too many times — wait 15 minutes.',
    'auth.reset_sent' => 'If that email exists, a reset link has been sent.',
    'auth.reset_invalid' => 'That reset link is invalid or has expired.',
    'auth.password_mismatch' => 'Passwords must match and be at least 10 characters.',
    'auth.reset_done' => 'Your password has been reset. You can now log in.',

    // Users
    'users.not_found' => 'User not found',
    'users.email_taken' => 'A user with that email already exists.',
    'users.created' => 'User created. A set-password link has been emailed (or logged, if SMTP is not yet configured).',
    'users.updated' => 'User updated.',
    'users.cannot_demote_last_admin' => 'You cannot demote the last active admin.',
    'users.cannot_disable_last_admin' => 'You cannot disable the last active admin.',
    'users.unknown_or_inactive' => 'Unknown or inactive user.',

    // CRM
    'crm.contact_name_required' => 'Contact name is required',
    'crm.interaction_not_found' => 'Interaction not found',
    'crm.contact_not_found' => 'Contact not found',

    // Projects
    'projects.updated' => 'Project updated.',
    'projects.deleted' => 'Project deleted.',
    'projects.member_added' => 'Member added.',
    'projects.not_found' => 'Project not found',
    'projects.role_invalid' => "Role must be 'collaborator' or 'viewer'",

    // Webhooks
    'webhooks.options_saved' => 'Webhook options saved.',
    'webhooks.not_found' => 'Webhook not found',
    'webhooks.delivery_not_found' => 'Delivery not found',
    'webhooks.name_invalid' => 'Name is required (max 100 characters).',
    'webhooks.url_invalid' => 'Enter a public http(s) URL.',
    'webhooks.events_required' => 'Choose at least one event.',

    // API / agent tokens
    'tokens.api_disabled' => 'API access is not enabled. Ask an admin to enable it in Settings → API & Agents.',
    'tokens.not_allowed' => 'You are not allowed to create agent tokens.',
    'tokens.name_required' => 'Give the token a name, e.g. "Claude Code laptop".',
    'tokens.not_found' => 'Token not found',
    'tokens.forbidden' => 'Forbidden',
    'tokens.scope_required' => 'Pick at least one scope.',
    'tokens.project_required' => 'Pick at least one project, or allow all projects.',
    'tokens.user_no_access' => 'That user cannot access project(s): {projects}.',

    // Tasks & columns
    'tasks.not_found' => 'Task not found',
    'tasks.comment_empty' => 'Comment cannot be empty',
    'tasks.label_required' => 'Label name is required',
    'tasks.wip_reached' => "Column '{column}' has reached its WIP limit ({limit})",
    'tasks.column_other_project' => 'That column belongs to a different project.',
    'columns.not_found' => 'Column not found',
    'columns.keep_one' => 'A project must keep at least one column.',
    'columns.not_empty' => 'Column is not empty. Choose a column to move its tasks to.',

    // Properties
    'properties.not_found' => 'Property not found',
    'properties.option_not_found' => 'Property option not found',
    'properties.invalid_type' => 'Invalid property type',
    'properties.no_options' => "Properties of type '{type}' do not support options",
    'properties.invalid_category' => 'Invalid status category',
    'properties.unsupported_type' => 'Unsupported property type',
    'properties.invalid_option' => 'Invalid option for this property',
    'properties.not_a_number' => 'Value must be a number',
    'properties.not_a_date' => 'Value must be a valid date',
    'properties.invalid_user' => 'Invalid user for this property',
    'properties.other_project' => "Property does not belong to this task's project",

    // Mailer test
    'mail.test_not_configured' => 'Host or From address not configured.',
    'mail.test_subject' => '[{app}] Test email',
    'mail.test_body' => 'This is a test email from Joseph. If you received this, SMTP is configured correctly.',
];
