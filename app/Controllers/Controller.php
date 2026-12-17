<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\App;
use Joseph\Core\Request;
use Joseph\Core\Response;
use Joseph\Core\Session;

/**
 * Base controller: every controller gets the App service locator and the
 * current Request, plus small render()/json()/redirect() helpers.
 */
abstract class Controller
{
    public function __construct(protected App $app, protected Request $request)
    {
    }

    protected function render(string $view, array $data = [], ?string $layout = 'layouts/app'): Response
    {
        $data['auth'] = $this->app->auth->user();
        $data['csrf'] = \Joseph\Core\Csrf::token();
        $data['flash_success'] = Session::flash('success');
        $data['flash_error'] = Session::flash('error');
        $data['vite'] = $this->app->vite;

        if ($layout === 'layouts/app' && $data['auth'] !== null) {
            $data['sidebarProjects'] ??= $this->app->projects->listForUser($data['auth']);
            $data['unreadCount'] ??= $this->app->notifications->unreadCount((int) $data['auth']['id']);
            $data['activeNav'] ??= 'home';

            if (!empty($data['activeProjectId']) && (bool) $this->app->settings->get('agent.enabled', false)) {
                $data['agentProjectId'] = (int) $data['activeProjectId'];
                foreach ($data['sidebarProjects'] as $sp) {
                    if ((int) $sp['id'] === $data['agentProjectId']) {
                        $data['agentProject'] = ['name' => $sp['name'], 'type' => $sp['type']];
                        break;
                    }
                }
            }
        }

        $html = $this->app->view->render($view, $data, $layout);
        return Response::html($html);
    }

    protected function json(array $data, int $status = 200): Response
    {
        return Response::json(['ok' => true, 'data' => $data], $status);
    }

    protected function jsonError(string $message, int $status = 422, array $fields = []): Response
    {
        $body = ['ok' => false, 'error' => $message];
        if ($fields !== []) {
            $body['fields'] = $fields;
        }
        return Response::json($body, $status);
    }

    protected function redirectTo(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function back(): Response
    {
        $referer = $this->request->header('Referer');
        return Response::redirect($referer ?: url('/'));
    }

    protected function userId(): int
    {
        $id = $this->app->auth->id();
        if ($id === null) {
            throw new \RuntimeException('userId() called without an authenticated user');
        }
        return $id;
    }

    protected function wantsIsland(): bool
    {
        return $this->request->isApi();
    }
}
