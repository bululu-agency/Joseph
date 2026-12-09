<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Auth\Auth;
use Joseph\Auth\Role;
use Joseph\Core\HttpException;
use Joseph\Core\I18n;
use Joseph\Core\Response;
use Joseph\Core\Session;
use Joseph\Core\Validator;

/**
 * Admin: user management. Enforces "the last active admin cannot be
 * demoted or disabled by themselves or anyone else".
 */
final class UserController extends Controller
{
    public function index(array $params): Response
    {
        $users = $this->app->db->fetchAll('SELECT * FROM ' . $this->app->db->table('users') . ' ORDER BY name ASC');
        return $this->render('users/index', ['users' => $users]);
    }

    public function create(array $params): Response
    {
        return $this->render('users/form', ['user' => null]);
    }

    public function store(array $params): Response
    {
        $v = Validator::make($this->request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email',
            'role' => 'required|in:admin,collaborator,viewer',
        ]);

        if ($v->fails()) {
            Session::flash('error', implode(' ', $v->errors()));
            return $this->redirectTo('/admin/users/create');
        }

        $data = $v->validated();
        $exists = $this->app->db->fetchColumn('SELECT COUNT(*) FROM ' . $this->app->db->table('users') . ' WHERE email = :e', ['e' => $data['email']]);
        if ((int) $exists > 0) {
            Session::flash('error', t('users.email_taken'));
            return $this->redirectTo('/admin/users/create');
        }

        // Temporary random password; the user sets their own via the
        // password-reset flow triggered by the welcome email.
        $tempPassword = bin2hex(random_bytes(16));
        $userId = $this->app->db->insert('users', [
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => Auth::hash($tempPassword),
            'role' => $data['role'],
            'timezone' => 'UTC',
            'is_active' => 1,
            'notify_email' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $token = bin2hex(random_bytes(32));
        $this->app->db->insert('password_resets', [
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 7 * 86400),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $setPasswordUrl = url('/reset-password/' . $token);
        if ($this->app->mailer->isConfigured()) {
            $appName = $this->app->settings->get('app.name', 'Joseph');
            // A brand-new user has no language yet, so the welcome mail goes out in English.
            [$html, $subject, $text] = I18n::with(I18n::DEFAULT, fn (): array => [
                $this->app->view->partial('emails/welcome', [
                    'name' => $data['name'],
                    'app_name' => $appName,
                    'set_password_url' => $setPasswordUrl,
                ]),
                t('emails.subject_prefix', ['subject' => t('emails.subject_welcome', ['app' => $appName])]),
                t('emails.welcome_text', ['url' => $setPasswordUrl]),
            ]);
            $this->app->mailer->send($data['email'], $data['name'], $subject, $html, $text);
        } else {
            $this->app->logger->info('Welcome / set-password link (SMTP not configured)', ['email' => $data['email'], 'url' => $setPasswordUrl]);
        }

        Session::flash('success', t('users.created'));
        return $this->redirectTo('/admin/users');
    }

    public function edit(array $params): Response
    {
        $id = (int) $params['id'];
        $user = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('users') . ' WHERE id = :id', ['id' => $id]);
        if ($user === null) {
            throw new HttpException(404, t('users.not_found'));
        }
        return $this->render('users/form', ['user' => $user]);
    }

    public function update(array $params): Response
    {
        $id = (int) $params['id'];
        $v = Validator::make($this->request->all(), [
            'name' => 'required|string|max:100',
            'role' => 'required|in:admin,collaborator,viewer',
        ]);

        if ($v->fails()) {
            Session::flash('error', implode(' ', $v->errors()));
            return $this->redirectTo('/admin/users/' . $id . '/edit');
        }

        $data = $v->validated();

        if ($data['role'] !== Role::ADMIN && $this->isLastActiveAdmin($id)) {
            Session::flash('error', t('users.cannot_demote_last_admin'));
            return $this->redirectTo('/admin/users/' . $id . '/edit');
        }

        $this->app->db->update('users', ['name' => $data['name'], 'role' => $data['role']], 'id = :id', ['id' => $id]);
        Session::flash('success', t('users.updated'));
        return $this->redirectTo('/admin/users');
    }

    public function toggleActive(array $params): Response
    {
        $id = (int) $params['id'];
        $user = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('users') . ' WHERE id = :id', ['id' => $id]);
        if ($user === null) {
            throw new HttpException(404, t('users.not_found'));
        }

        $disabling = (bool) $user['is_active'];
        if ($disabling && $this->isLastActiveAdmin($id)) {
            Session::flash('error', t('users.cannot_disable_last_admin'));
            return $this->redirectTo('/admin/users');
        }

        $this->app->db->update('users', ['is_active' => $disabling ? 0 : 1], 'id = :id', ['id' => $id]);
        return $this->redirectTo('/admin/users');
    }

    private function isLastActiveAdmin(int $userId): bool
    {
        $user = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('users') . ' WHERE id = :id', ['id' => $userId]);
        if ($user === null || $user['role'] !== Role::ADMIN || !(bool) $user['is_active']) {
            return false;
        }

        $otherAdmins = (int) $this->app->db->fetchColumn(
            "SELECT COUNT(*) FROM " . $this->app->db->table('users') . " WHERE role = 'admin' AND is_active = 1 AND id != :id",
            ['id' => $userId]
        );

        return $otherAdmins === 0;
    }
}
