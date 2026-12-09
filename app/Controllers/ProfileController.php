<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Auth\Auth;
use Joseph\Core\I18n;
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

        // '' = automatic (browser language). Anything unsupported is ignored.
        $requested = (string) $this->request->post('locale', '');
        $locale = isset(I18n::SUPPORTED[$requested]) ? $requested : null;

        if ($name !== '') {
            $this->app->db->update('users', [
                'name' => $name,
                'timezone' => $timezone,
                'locale' => $locale,
                'notify_email' => $notifyEmail,
            ], 'id = :id', ['id' => $userId]);

            // Remember the choice for the login page and after logout.
            setcookie(I18n::COOKIE, $locale ?? '', [
                'expires' => $locale === null ? time() - 3600 : time() + 365 * 86400,
                'path' => '/',
                'samesite' => 'Lax',
                'httponly' => true,
            ]);
            I18n::set($locale ?? I18n::detect($this->request, null));
        }

        $newPassword = (string) $this->request->post('new_password', '');
        if ($newPassword !== '') {
            if (mb_strlen($newPassword) < 10) {
                Session::flash('error', t('profile.password_too_short'));
                return $this->redirectTo('/profile');
            }
            $current = (string) $this->request->post('current_password', '');
            if (!Auth::verify($current, $this->app->auth->user()['password_hash'])) {
                Session::flash('error', t('profile.password_incorrect'));
                return $this->redirectTo('/profile');
            }
            $this->app->db->update('users', ['password_hash' => Auth::hash($newPassword)], 'id = :id', ['id' => $userId]);
        }

        Session::flash('success', t('profile.updated'));
        return $this->redirectTo('/profile');
    }

    public function agents(array $params): Response
    {
        $me = $this->app->auth->user();
        $mcpEnabled = (bool) $this->app->settings->get('mcp.enabled', false);
        $allowUserTokens = (bool) $this->app->settings->get('mcp.allow_user_tokens', false);
        return $this->render('profile/agents', [
            'tokenIsland' => $this->app->apiTokenIsland($me, false, $this->app->gate->isAdmin() || ($mcpEnabled && $allowUserTokens)),
            'mcpEnabled' => $mcpEnabled,
        ]);
    }
}
