<?php

declare(strict_types=1);

namespace Joseph\Core;

use Joseph\App;
use Joseph\Api\ApiGuard;
use Joseph\Auth\Role;
use Joseph\Core\HttpException;

/**
 * Minimal method+path router with {param} placeholders, grouping (prefix /
 * role / guest), and CSRF enforcement on state-changing requests.
 */
final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $path, array $handler, array $opts = []): void
    {
        $this->add('GET', $path, $handler, $opts);
    }

    public function post(string $path, array $handler, array $opts = []): void
    {
        $this->add('POST', $path, $handler, $opts);
    }

    public function put(string $path, array $handler, array $opts = []): void
    {
        $this->add('PUT', $path, $handler, $opts);
    }

    public function patch(string $path, array $handler, array $opts = []): void
    {
        $this->add('PATCH', $path, $handler, $opts);
    }

    public function delete(string $path, array $handler, array $opts = []): void
    {
        $this->add('DELETE', $path, $handler, $opts);
    }

    public function group(array $opts, callable $fn): void
    {
        $this->groupStack[] = $opts;
        $fn($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $path, array $handler, array $opts): void
    {
        $prefix = '';
        $merged = [];
        foreach ($this->groupStack as $group) {
            $prefix .= $group['prefix'] ?? '';
            $merged = array_merge($merged, $group);
        }
        $merged = array_merge($merged, $opts);

        $fullPath = rtrim($prefix . $path, '/');
        $fullPath = $fullPath === '' ? '/' : $fullPath;

        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath,
            'regex' => $this->toRegex($fullPath),
            'handler' => $handler,
            'opts' => $merged,
        ];
    }

    private function toRegex(string $path): string
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    public function dispatch(Request $request, App $app): Response
    {
        $method = $request->method();
        $path = $request->path();

        // Token API: /api/v1/<x> is served by the same JSON routes as the
        // browser's /api/<x>, but authenticated by bearer token instead of
        // session + CSRF. Routes opt out with ['api' => false].
        $apiMode = $path === '/api/v1' || str_starts_with($path, '/api/v1/');
        if ($apiMode) {
            $path = '/api/' . ltrim(substr($path, 7), '/');
        }

        $matchedPath = false;
        foreach ($this->routes as $route) {
            if ($apiMode && (!str_starts_with($route['path'], '/api/') || ($route['opts']['api'] ?? true) === false)) {
                continue;
            }
            if (preg_match($route['regex'], $path, $m) !== 1) {
                continue;
            }
            $matchedPath = true;
            if ($route['method'] !== $method) {
                continue;
            }

            $params = array_filter($m, static fn ($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
            return $this->run($route, $params, $request, $app, $apiMode);
        }

        if ($matchedPath) {
            return $this->error($request, $app, 405, 'Method not allowed');
        }

        return $this->error($request, $app, 404, 'Not found');
    }

    private function run(array $route, array $params, Request $request, App $app, bool $apiMode = false): Response
    {
        $opts = $route['opts'];
        $auth = $app->auth;

        $isGuest = $opts['guest'] ?? false;

        if ($apiMode && ($opts['api'] ?? null) !== 'self') {
            try {
                (new ApiGuard($app))->authenticate($request, $route, $params);
            } catch (HttpException $e) {
                $response = $this->error($request, $app, $e->status(), $e->getMessage(), $e->fields());
                return $e->status() === 401 ? $response->withHeader('WWW-Authenticate', 'Bearer realm="Joseph API"') : $response;
            }
            $isGuest = true; // authenticated above; skip the session check below
        }

        if (!$isGuest && !$auth->check()) {
            if ($request->wantsJson()) {
                return Response::json(['ok' => false, 'error' => 'Authentication required'], 401);
            }
            return Response::redirect(url('/login'));
        }

        if (isset($opts['role']) && $auth->check()) {
            $required = $opts['role'];
            $userRole = $auth->user()['role'];
            if (!Role::atLeast($userRole, $required)) {
                return $this->error($request, $app, 403, 'Forbidden');
            }
        }

        $csrfExempt = $apiMode || ($opts['csrf'] ?? true) === false;
        if (!$csrfExempt && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->post('_token') ?? $request->header('X-CSRF-Token') ?? ($request->json()['_token'] ?? null);
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                return $this->error($request, $app, 419, 'Your session expired. Please refresh and try again.');
            }
        }

        [$class, $action] = $route['handler'];
        $controller = new $class($app, $request);

        try {
            return $controller->$action($params);
        } catch (HttpException $e) {
            return $this->error($request, $app, $e->status(), $e->getMessage(), $e->fields());
        }
    }

    private function error(Request $request, App $app, int $status, string $message, array $fields = []): Response
    {
        if ($request->wantsJson()) {
            $body = ['ok' => false, 'error' => $message];
            if ($fields !== []) {
                $body['fields'] = $fields;
            }
            return Response::json($body, $status);
        }

        $viewName = 'errors/' . $status;
        if (is_file($app->viewsDir . '/' . $viewName . '.php')) {
            $layout = $app->auth->check() ? 'layouts/app' : 'layouts/guest';
            $html = $app->view->render($viewName, ['message' => $message, 'status' => $status], $layout);
            return Response::html($html, $status);
        }

        return Response::html('<h1>' . e((string) $status) . '</h1><p>' . e($message) . '</p>', $status);
    }
}
