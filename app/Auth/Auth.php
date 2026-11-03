<?php

declare(strict_types=1);

namespace Joseph\Auth;

use Joseph\Core\Config;
use Joseph\Core\Database;
use Joseph\Core\Session;

/**
 * Authentication: session user, remember-me cookies, login rate limiting.
 */
final class Auth
{
    private ?array $user = null;
    private bool $booted = false;

    public function __construct(private Database $db)
    {
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        $userId = Session::get('user_id');
        if ($userId !== null) {
            $user = $this->findActiveUser((int) $userId);
            if ($user !== null) {
                $this->user = $user;
                return;
            }
            Session::remove('user_id');
        }

        $this->attemptRememberMe();
    }

    public function user(): ?array
    {
        return $this->user;
    }

    /**
     * Set the current user directly, bypassing session/remember-me. Used
     * by the MCP server (§17.6): a bearer-token request has no session,
     * but every Service must still see a normal "logged in" user so Gate,
     * EventBus listeners, and attribution all behave identically to the
     * browser.
     */
    public function setUser(array $user): void
    {
        $this->booted = true;
        $this->user = $user;
    }

    public function id(): ?int
    {
        return $this->user !== null ? (int) $this->user['id'] : null;
    }

    public function check(): bool
    {
        return $this->user !== null;
    }

    public function isAdmin(): bool
    {
        return $this->user !== null && $this->user['role'] === Role::ADMIN;
    }

    private function findActiveUser(int $id): ?array
    {
        $user = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE id = :id AND is_active = 1',
            ['id' => $id]
        );
        return $user ?: null;
    }

    public function attempt(string $email, string $password, bool $remember = false): bool
    {
        if ($this->isRateLimited($email)) {
            return false;
        }

        $user = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('users') . ' WHERE email = :email AND is_active = 1',
            ['email' => $email]
        );

        if ($user === null || !self::verify($password, $user['password_hash'])) {
            $this->recordFailure($email);
            return false;
        }

        $this->clearFailures($email);
        $this->login($user);

        if ($remember) {
            $this->rememberMe((int) $user['id']);
        }

        return true;
    }

    public function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', $user['id']);
        $this->user = $user;

        $this->db->update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $user['id']]);
    }

    public function logout(): void
    {
        $userId = $this->id();
        if ($userId !== null) {
            $this->db->delete('remember_tokens', 'user_id = :uid', ['uid' => $userId]);
        }
        $this->clearRememberCookie();
        Session::destroy();
        $this->user = null;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    // ---- Remember-me ----

    private function rememberMe(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $hash = hash('sha256', $validator);
        $expires = date('Y-m-d H:i:s', time() + 30 * 86400);

        $this->db->insert('remember_tokens', [
            'user_id' => $userId,
            'selector' => $selector,
            'validator_hash' => $hash,
            'expires_at' => $expires,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $secure = (($_SERVER['HTTPS'] ?? '') !== '') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie('joseph_rm', $selector . ':' . $validator, [
            'expires' => time() + 30 * 86400,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $secure,
        ]);
    }

    private function attemptRememberMe(): void
    {
        $cookie = $_COOKIE['joseph_rm'] ?? null;
        if (!is_string($cookie) || !str_contains($cookie, ':')) {
            return;
        }

        [$selector, $validator] = explode(':', $cookie, 2);

        $row = $this->db->fetchOne(
            'SELECT * FROM ' . $this->db->table('remember_tokens') . ' WHERE selector = :s AND expires_at > NOW()',
            ['s' => $selector]
        );

        if ($row === null || !hash_equals($row['validator_hash'], hash('sha256', $validator))) {
            $this->clearRememberCookie();
            return;
        }

        $user = $this->findActiveUser((int) $row['user_id']);
        if ($user === null) {
            return;
        }

        // Rotate the token on every use.
        $this->db->delete('remember_tokens', 'id = :id', ['id' => $row['id']]);
        Session::set('user_id', $user['id']);
        $this->user = $user;
        $this->rememberMe((int) $user['id']);
    }

    private function clearRememberCookie(): void
    {
        setcookie('joseph_rm', '', ['expires' => time() - 3600, 'path' => '/']);
    }

    // ---- Login rate limiting: 5 failures / 15 min per email+IP ----

    private function rateLimitKey(string $email): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return 'ratelimit-' . hash('sha256', strtolower($email) . '|' . $ip) . '.json';
    }

    private function rateLimitPath(string $email): string
    {
        $dir = Config::get('app.storage_cache_dir', __DIR__ . '/../../storage/cache');
        return rtrim((string) $dir, '/') . '/' . $this->rateLimitKey($email);
    }

    private function isRateLimited(string $email): bool
    {
        $path = $this->rateLimitPath($email);
        if (!is_file($path)) {
            return false;
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            return false;
        }
        if (($data['count'] ?? 0) >= 5 && time() < ($data['until'] ?? 0)) {
            return true;
        }
        return false;
    }

    private function recordFailure(string $email): void
    {
        $path = $this->rateLimitPath($email);
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $data = is_array($data) ? $data : ['count' => 0, 'until' => 0];

        if (time() > ($data['until'] ?? 0)) {
            $data = ['count' => 0, 'until' => time() + 900];
        }

        $data['count'] = ($data['count'] ?? 0) + 1;
        @file_put_contents($path, json_encode($data));
    }

    private function clearFailures(string $email): void
    {
        $path = $this->rateLimitPath($email);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
