<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\I18n;
use Joseph\Core\Response;
use Joseph\Core\Session;
use Joseph\Core\Validator;

final class AuthController extends Controller
{
    public function showLogin(array $params): Response
    {
        if ($this->app->auth->check()) {
            return $this->redirectTo('/');
        }
        return $this->render('auth/login', [], 'layouts/guest');
    }

    public function login(array $params): Response
    {
        $v = Validator::make($this->request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($v->fails()) {
            Session::set('_old', $this->request->all());
            Session::flash('error', t('auth.invalid_input'));
            return $this->redirectTo('/login');
        }

        $data = $v->validated();
        $remember = (bool) $this->request->post('remember');

        if (!$this->app->auth->attempt($data['email'], $data['password'], $remember)) {
            Session::set('_old', ['email' => $data['email']]);
            Session::flash('error', t('auth.bad_credentials'));
            return $this->redirectTo('/login');
        }

        return $this->redirectTo('/');
    }

    public function logout(array $params): Response
    {
        $this->app->auth->logout();
        return $this->redirectTo('/login');
    }

    public function showForgot(array $params): Response
    {
        return $this->render('auth/forgot', [], 'layouts/guest');
    }

    public function sendReset(array $params): Response
    {
        $email = (string) $this->request->post('email', '');
        $user = $this->app->db->fetchOne('SELECT * FROM ' . $this->app->db->table('users') . ' WHERE email = :e', ['e' => $email]);

        // Always show the same message, whether or not the email exists.
        Session::flash('success', t('auth.reset_sent'));

        if ($user !== null) {
            $token = bin2hex(random_bytes(32));
            $this->app->db->insert('password_resets', [
                'user_id' => $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $resetUrl = url('/reset-password/' . $token);

            if ($this->app->mailer->isConfigured()) {
                // The recipient's language, not the (anonymous) requester's.
                [$html, $subject, $text] = I18n::with((string) ($user['locale'] ?? '') ?: I18n::DEFAULT, fn (): array => [
                    $this->app->view->partial('emails/password-reset', [
                        'name' => $user['name'],
                        'reset_url' => $resetUrl,
                        'expires_minutes' => 60,
                    ]),
                    t('emails.subject_prefix', ['subject' => t('emails.subject_password_reset')]),
                    t('emails.password_reset_text', ['url' => $resetUrl]),
                ]);
                $this->app->mailer->send($user['email'], $user['name'], $subject, $html, $text);
            } else {
                // No SMTP configured yet — log it so the flow is testable.
                $this->app->logger->info('Password reset link (SMTP not configured)', ['email' => $email, 'url' => $resetUrl]);
            }
        }

        return $this->redirectTo('/login');
    }

    public function showReset(array $params): Response
    {
        $token = $params['token'];
        $row = $this->app->db->fetchOne(
            'SELECT * FROM ' . $this->app->db->table('password_resets')
            . ' WHERE token_hash = :h AND used_at IS NULL AND expires_at > NOW()',
            ['h' => hash('sha256', $token)]
        );

        if ($row === null) {
            Session::flash('error', t('auth.reset_invalid'));
            return $this->redirectTo('/forgot-password');
        }

        return $this->render('auth/reset', ['token' => $token], 'layouts/guest');
    }

    public function reset(array $params): Response
    {
        $token = (string) $this->request->post('token', '');
        $password = (string) $this->request->post('password', '');
        $confirm = (string) $this->request->post('password_confirmation', '');

        if (mb_strlen($password) < 10 || $password !== $confirm) {
            Session::flash('error', t('auth.password_mismatch'));
            return $this->redirectTo('/reset-password/' . $token);
        }

        $row = $this->app->db->fetchOne(
            'SELECT * FROM ' . $this->app->db->table('password_resets')
            . ' WHERE token_hash = :h AND used_at IS NULL AND expires_at > NOW()',
            ['h' => hash('sha256', $token)]
        );

        if ($row === null) {
            Session::flash('error', t('auth.reset_invalid'));
            return $this->redirectTo('/forgot-password');
        }

        $this->app->db->update('users', ['password_hash' => \Joseph\Auth\Auth::hash($password)], 'id = :id', ['id' => $row['user_id']]);
        $this->app->db->update('password_resets', ['used_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $row['id']]);

        Session::flash('success', t('auth.reset_done'));
        return $this->redirectTo('/login');
    }
}
