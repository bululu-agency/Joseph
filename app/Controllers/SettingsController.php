<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\HttpException;
use Joseph\Core\Response;
use Joseph\Core\Session;

final class SettingsController extends Controller
{
    public function general(array $params): Response
    {
        return $this->render('settings/general', ['settings' => $this->app->settings]);
    }

    public function saveGeneral(array $params): Response
    {
        $name = trim((string) $this->request->post('app_name', ''));

        if ($name !== '') {
            $this->app->settings->set('app.name', $name);
        }
        $this->app->settings->set('notifications.task_assigned', $this->request->post('notif_task_assigned') ? '1' : '0');
        $this->app->settings->set('notifications.task_moved', $this->request->post('notif_task_moved') ? '1' : '0');
        $this->app->settings->set('notifications.comment_added', $this->request->post('notif_comment_added') ? '1' : '0');

        Session::flash('success', t('settings.saved'));
        return $this->redirectTo('/admin/settings');
    }

    public function smtp(array $params): Response
    {
        return $this->render('settings/smtp', [
            'smtp' => $this->app->settings->smtp(),
            'settings_fallback' => (bool) $this->app->settings->get('mail.fallback_to_php_mail', false),
        ]);
    }

    public function saveSmtp(array $params): Response
    {
        $this->app->settings->set('smtp.enabled', $this->request->post('enabled') ? '1' : '0');
        $this->app->settings->set('smtp.host', trim((string) $this->request->post('host', '')));
        $this->app->settings->set('smtp.port', (string) (int) $this->request->post('port', 587));
        $this->app->settings->set('smtp.encryption', (string) $this->request->post('encryption', 'tls'));
        $this->app->settings->set('smtp.username', trim((string) $this->request->post('username', '')));

        $password = (string) $this->request->post('password', '');
        if ($password !== '') {
            $this->app->settings->set('smtp.password', $password, true);
        }

        $fromEmail = trim((string) $this->request->post('from_email', ''));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', t('settings.from_email_invalid'));
            return $this->redirectTo('/admin/settings/smtp');
        }
        $this->app->settings->set('mail.from_name', trim((string) $this->request->post('from_name', '')));
        $this->app->settings->set('mail.from_email', $fromEmail);
        $this->app->settings->set('smtp.timeout', (string) max(1, (int) $this->request->post('timeout', 10)));
        $this->app->settings->set('mail.fallback_to_php_mail', $this->request->post('fallback') ? '1' : '0');

        Session::flash('success', t('settings.smtp_saved'));
        return $this->redirectTo('/admin/settings/smtp');
    }

    public function testSmtp(array $params): Response
    {
        $to = (string) $this->request->input('to', '');
        if ($to === '') {
            return $this->jsonError(t('settings.test_email_required'), 422);
        }
        $result = $this->app->mailer->test($to);
        return $this->json($result);
    }

    public function mcp(array $params): Response
    {
        $me = $this->app->auth->user();
        return $this->render('settings/mcp', [
            'activeNav' => 'settings',
            'mcpSettings' => $this->app->settings->all('mcp.'),
            'tokenIsland' => $this->app->apiTokenIsland($me, true),
        ]);
    }

    public function saveMcp(array $params): Response
    {
        $this->app->settings->set('mcp.enabled', $this->request->post('enabled') ? '1' : '0');
        $this->app->settings->set('mcp.allow_user_tokens', $this->request->post('allow_user_tokens') ? '1' : '0');
        $this->app->settings->set('mcp.max_token_days', (string) max(0, (int) $this->request->post('max_token_days', 365)));
        $this->app->settings->set('mcp.rate_limit_per_minute', (string) max(1, (int) $this->request->post('rate_limit_per_minute', 120)));
        $this->app->settings->set('mcp.log_retention_days', (string) max(1, (int) $this->request->post('log_retention_days', 90)));
        $this->app->settings->set('mcp.log_bodies', $this->request->post('log_bodies') ? '1' : '0');

        Session::flash('success', t('settings.mcp_saved'));
        return $this->redirectTo('/admin/settings/mcp');
    }

    public function mcpLog(array $params): Response
    {
        $filters = $this->request->all();
        $where = ['1=1'];
        $queryParams = [];

        foreach (['user_id' => 'r.user_id', 'token_id' => 'r.token_id', 'tool' => 'r.tool_name', 'outcome' => 'r.outcome'] as $key => $col) {
            if (!empty($filters[$key])) {
                $where[] = "$col = :$key";
                $queryParams[$key] = $filters[$key];
            }
        }

        $rows = $this->app->db->fetchAll(
            'SELECT r.*, u.name AS user_name FROM ' . $this->app->db->table('mcp_requests') . ' r '
            . 'LEFT JOIN ' . $this->app->db->table('users') . ' u ON u.id = r.user_id '
            . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC LIMIT 200',
            $queryParams
        );

        return $this->render('settings/mcp-log', ['rows' => $rows]);
    }

    public function system(array $params): Response
    {
        $migrator = new \Joseph\Database\Migrator($this->app->db, $this->app->baseDir . '/database/migrations');
        return $this->render('settings/general', [
            'settings' => $this->app->settings,
            'migrationStatus' => $migrator->status(),
            'version' => $this->app->vite->version(),
        ]);
    }

    public function migrate(array $params): Response
    {
        $migrator = new \Joseph\Database\Migrator($this->app->db, $this->app->baseDir . '/database/migrations');
        $count = $migrator->up();
        Session::flash('success', $count === 0 ? t('settings.migrate_none') : t('settings.migrate_applied', ['count' => $count]));
        return $this->redirectTo('/admin/system');
    }
}
