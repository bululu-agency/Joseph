<?php

declare(strict_types=1);

namespace Joseph;

use Joseph\Auth\Auth;
use Joseph\Auth\Gate;
use Joseph\Core\Config;
use Joseph\Core\Database;
use Joseph\Core\I18n;
use Joseph\Core\Logger;
use Joseph\Core\Request;
use Joseph\Core\Response;
use Joseph\Core\Router;
use Joseph\Core\Session;
use Joseph\Core\Vite;
use Joseph\Core\View;
use Joseph\Services\EventBus;
use Joseph\Services\HttpClient;
use Joseph\Services\Mailer;
use Joseph\Services\NotificationService;
use Joseph\Services\SettingsService;
use Joseph\Services\WebhookDispatcher;
use Joseph\Services\ProjectService;
use Joseph\Services\ColumnService;
use Joseph\Services\BoardService;
use Joseph\Services\TaskService;
use Joseph\Services\CrmService;
use Joseph\Services\PropertyService;
use Joseph\Models\Model;

/**
 * Application bootstrapper and service locator. Deliberately simple —
 * this is not a DI container, just a bag of ready-to-use services that
 * controllers reach through $this->app->xxx.
 */
final class App
{
    public readonly Database $db;
    public readonly Auth $auth;
    public readonly Gate $gate;
    public readonly View $view;
    public readonly Vite $vite;
    public readonly Logger $logger;
    public readonly SettingsService $settings;
    public readonly Mailer $mailer;
    public readonly HttpClient $http;
    public readonly WebhookDispatcher $webhooks;
    public readonly NotificationService $notifications;
    public readonly EventBus $events;
    public readonly ProjectService $projects;
    public readonly ColumnService $columns;
    public readonly BoardService $board;
    public readonly TaskService $tasks;
    public readonly CrmService $crm;
    public readonly PropertyService $properties;
    public readonly Router $router;

    /** Set by ApiGuard when the request was authenticated by an API token. */
    public ?\Joseph\Mcp\McpContext $apiContext = null;
    public readonly string $viewsDir;
    public readonly string $storageDir;
    public readonly string $baseDir;

    /** Jobs to run after the HTTP response has been sent (emails, webhook delivery). */
    private array $deferredJobs = [];

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, '/');
        $this->viewsDir = $this->baseDir . '/views';
        $this->storageDir = $this->baseDir . '/storage';

        Config::load($this->baseDir . '/config/config.php');
        date_default_timezone_set('UTC');

        $this->logger = new Logger($this->storageDir . '/logs');
        $this->registerErrorHandlers();

        if (PHP_SAPI === 'cli') {
            $_SESSION = [];
        } else {
            Session::start((array) Config::get('session', []));
        }

        $this->db = new Database((array) Config::get('db', []));
        $this->auth = new Auth($this->db);
        $this->auth->boot();
        $this->gate = new Gate($this->auth, $this->db);
        $this->view = new View($this->viewsDir);
        $this->vite = new Vite($this->baseDir . '/public', $this->storageDir);

        $this->settings = new SettingsService($this->db, (string) Config::get('app.key', ''));
        $this->http = new HttpClient();
        $this->http->setAllowPrivate((bool) $this->settings->get('webhooks.allow_private', false));
        $this->mailer = new Mailer($this->settings, $this->logger);
        $this->webhooks = new WebhookDispatcher($this->db, $this->settings, $this->http, $this->logger);
        $this->notifications = new NotificationService($this->db, $this->settings, $this->mailer, $this->view, $this->logger, $this);

        $this->events = new EventBus($this->logger);
        $this->events->on('*', [$this->webhooks, 'handle']);
        $this->events->on('task.assigned', [$this->notifications, 'onTaskAssigned']);
        $this->events->on('task.moved', [$this->notifications, 'onTaskMoved']);
        $this->events->on('comment.added', [$this->notifications, 'onCommentAdded']);

        $this->projects = new ProjectService($this->db, $this->events);
        $this->columns = new ColumnService($this->db, $this->events);
        $this->crm = new CrmService($this->db, $this->events);
        $this->properties = new PropertyService($this->db);
        $this->board = new BoardService($this->db, $this->columns, $this->crm, $this->properties);
        $this->tasks = new TaskService($this->db, $this->columns, $this->events);

        Model::boot($this->db);
        I18n::boot($this->baseDir . '/lang');

        $this->router = new Router();
        $router = $this->router; // in scope for routes.php, which registers routes on it
        require $this->baseDir . '/app/routes.php';
    }

    public function defer(callable $job): void
    {
        $this->deferredJobs[] = $job;
    }

    private ?\Joseph\Agent\AgentServices $agent = null;

    public function agent(): \Joseph\Agent\AgentServices
    {
        return $this->agent ??= new \Joseph\Agent\AgentServices($this);
    }

    private ?\Joseph\Core\Crypto $crypto = null;

    public function crypto(): \Joseph\Core\Crypto
    {
        return $this->crypto ??= new \Joseph\Core\Crypto((string) Config::get('app.key', ''));
    }

    public function canFinishRequest(): bool
    {
        return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
    }

    public function run(): void
    {
        $request = Request::fromGlobals();
        $this->auth->boot();
        I18n::set(I18n::detect($request, $this->auth->user()));
        $response = $this->router->dispatch($request, $this);
        $response->send();

        $this->runDeferredJobs();
    }

    /**
     * Run webhook deliveries / emails after the HTTP response is flushed,
     * so a slow SMTP server or webhook target never delays the browser.
     * Falls back gracefully when fastcgi_finish_request isn't available.
     */
    private function runDeferredJobs(): void
    {
        if ($this->deferredJobs === [] && !$this->hasBackgroundSweeps()) {
            return;
        }

        ignore_user_abort(true);
        Session::release();

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }

        foreach ($this->deferredJobs as $job) {
            try {
                $job();
            } catch (\Throwable $e) {
                $this->logger->exception($e);
            }
        }

        $this->runBackgroundSweeps();
    }

    private function hasBackgroundSweeps(): bool
    {
        return random_int(1, 20) === 1;
    }

    private function runBackgroundSweeps(): void
    {
        if (random_int(1, 20) === 1) {
            try {
                $this->webhooks->retryPending(5);
            } catch (\Throwable $e) {
                $this->logger->exception($e);
            }
        }
    }

    /**
     * Props for the ApiTokens island, shared by the profile page (own
     * tokens) and the admin page (everyone's tokens).
     */
    public function apiTokenIsland(array $me, bool $asAdminList, ?bool $canCreate = null): array
    {
        $service = new Services\ApiTokenService($this->db, $this->projects);
        $admin = $this->gate->isAdmin();
        $projects = array_map(
            static fn ($p) => ['id' => (int) $p['id'], 'name' => $p['name'], 'type' => $p['type']],
            $this->projects->listForUser($me)
        );
        $users = $admin
            ? array_map(static fn ($u) => ['id' => (int) $u['id'], 'name' => $u['name']], $this->db->fetchAll('SELECT id, name FROM ' . $this->db->table('users') . ' WHERE is_active = 1 ORDER BY name'))
            : [];

        return [
            'tokens' => $service->list($asAdminList && $admin ? null : (int) $me['id']),
            'canCreate' => $canCreate ?? $admin,
            'isAdmin' => $admin,
            'meId' => (int) $me['id'],
            'users' => $users,
            'projects' => $projects,
            'scopes' => Services\ApiTokenService::SCOPES,
            'maxDays' => (int) $this->settings->get('mcp.max_token_days', 365),
            'endpoints' => [
                'api' => url('/api/v1'),
                'mcp' => url('/api/v1/mcp'),
                'docs' => url('/api/docs'),
            ],
        ];
    }

    private function registerErrorHandlers(): void
    {
        set_exception_handler(function (\Throwable $e): void {
            $this->logger->exception($e);
            http_response_code(500);
            $debug = Config::get('app.debug', false);
            if ($debug) {
                echo '<pre>' . e((string) $e) . '</pre>';
            } else {
                echo '<h1>500</h1><p>Something went wrong.</p>';
            }
        });

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            $this->logger->error($message, ['file' => $file, 'line' => $line]);
            return true;
        });
    }
}
