<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Auth\Auth;
use Joseph\Core\Response;
use Joseph\Core\Session;

final class ProfileController extends Controller
{
    public function edit(array $params): Response
    {
        return $this->render('profile/edit', ['user' => $this->app->auth->user()]);
    }

    public function update(array $params): Response
    {
        $userId = $this->userId();
        $name = trim((string) $this->request->post('name', ''));
        $timezone = (string) $this->request->post('timezone', 'UTC');
        $notifyEmail = $this->request->post('notify_email') ? 1 : 0;

        if ($name !== '') {
            $this->app->db->update('users', [
                'name' => $name,
                'timezone' => $timezone,
                'notify_email' => $notifyEmail,
            ], 'id = :id', ['id' => $userId]);
        }

        $newPassword = (string) $this->request->post('new_password', '');
        if ($newPassword !== '') {
            if (mb_strlen($newPassword) < 10) {
                Session::flash('error', 'New password must be at least 10 characters.');
                return $this->redirectTo('/profile');
            }
            $current = (string) $this->request->post('current_password', '');
            if (!Auth::verify($current, $this->app->auth->user()['password_hash'])) {
                Session::flash('error', 'Current password is incorrect.');
                return $this->redirectTo('/profile');
            }
            $this->app->db->update('users', ['password_hash' => Auth::hash($newPassword)], 'id = :id', ['id' => $userId]);
        }

        Session::flash('success', 'Profile updated.');
        return $this->redirectTo('/profile');
    }

    public function agents(array $params): Response
    {
        $tokens = $this->app->db->fetchAll(
            'SELECT * FROM ' . $this->app->db->table('mcp_tokens') . ' WHERE user_id = :u ORDER BY created_at DESC',
            ['u' => $this->userId()]
        );
        $mcpEnabled = (bool) $this->app->settings->get('mcp.enabled', false);
        $allowUserTokens = (bool) $this->app->settings->get('mcp.allow_user_tokens', false);
        return $this->render('profile/agents', [
            'tokens' => $tokens,
            'canCreate' => $this->app->gate->isAdmin() || ($mcpEnabled && $allowUserTokens),
            'mcpEnabled' => $mcpEnabled,
        ]);
    }
}
