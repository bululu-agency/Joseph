<?php

declare(strict_types=1);

namespace Joseph\Agent;

use Joseph\Agent\Config\AgentConfigRepository;
use Joseph\Agent\Config\AgentConfigResolver;
use Joseph\Agent\Config\ConnectionRepository;
use Joseph\Agent\Llm\ProviderFactory;
use Joseph\Agent\Mcp\McpServerRepository;
use Joseph\Agent\Mcp\McpToolProvider;
use Joseph\Agent\Skills\SkillRepository;
use Joseph\Agent\Skills\SkillService;
use Joseph\Agent\Runtime\AgentLoop;
use Joseph\Agent\Runtime\AgentPump;
use Joseph\Agent\Runtime\AgentWorker;
use Joseph\Agent\Runtime\ContextWindow;
use Joseph\Agent\Runtime\EventsBuilder;
use Joseph\Agent\Runtime\Housekeeping;
use Joseph\Agent\Runtime\MessageRepository;
use Joseph\Agent\Runtime\PromptBuilder;
use Joseph\Agent\Runtime\QuotaGuard;
use Joseph\Agent\Runtime\RunNotifier;
use Joseph\Agent\Runtime\RunRepository;
use Joseph\Agent\Runtime\SessionService;
use Joseph\Agent\Runtime\UsageRecorder;
use Joseph\Agent\Tools\ToolCatalog;
use Joseph\Agent\Tools\ToolDispatcher;
use Joseph\App;

/** Lazy wiring for the agent subsystem; nothing is built unless a feature touches it. */
final class AgentServices
{
    private array $cache = [];

    public function __construct(private App $app)
    {
    }

    private function once(string $key, callable $factory): mixed
    {
        return $this->cache[$key] ??= $factory();
    }

    public function configs(): AgentConfigRepository
    {
        return $this->once('configs', fn () => new AgentConfigRepository($this->app->db));
    }

    public function resolver(): AgentConfigResolver
    {
        return $this->once('resolver', fn () => new AgentConfigResolver($this->configs(), $this->app->settings));
    }

    public function connections(): ConnectionRepository
    {
        return $this->once('connections', fn () => new ConnectionRepository($this->app->db, $this->app->crypto()));
    }

    public function providers(): ProviderFactory
    {
        return $this->once('providers', fn () => new ProviderFactory($this->app->http, [
            'name' => (string) $this->app->settings->get('app.name', 'Joseph'),
            'url' => (string) $this->app->settings->get('app.url', ''),
        ]));
    }

    public function runs(): RunRepository
    {
        return $this->once('runs', fn () => new RunRepository($this->app->db));
    }

    public function messages(): MessageRepository
    {
        return $this->once('messages', fn () => new MessageRepository($this->app->db));
    }

    public function sessions(): SessionService
    {
        return $this->once('sessions', fn () => new SessionService($this->app->db, $this->app->settings, $this->resolver(), $this->runs(), $this->messages()));
    }

    public function skillRepository(): SkillRepository
    {
        return $this->once('skillRepo', fn () => new SkillRepository($this->app->db, $this->app->crypto()));
    }

    public function skills(): SkillService
    {
        return $this->once('skills', fn () => new SkillService($this->skillRepository(), $this->app->http));
    }

    public function mcpServers(): McpServerRepository
    {
        return $this->once('mcpServers', fn () => new McpServerRepository($this->app->db, $this->app->crypto(), $this->app->http, $this->app->settings));
    }

    public function catalog(): ToolCatalog
    {
        return $this->once('catalog', function () {
            $catalog = new ToolCatalog($this->app);
            $catalog->addProvider(fn (AgentContext $ctx) => $this->skills()->toolsFor($ctx));
            $mcp = new McpToolProvider($this->mcpServers(), $this->app->logger);
            $catalog->addProvider(fn (AgentContext $ctx) => $mcp->toolsFor($ctx));
            return $catalog;
        });
    }

    public function notifier(): RunNotifier
    {
        return $this->once('notifier', fn () => new RunNotifier($this->app->db, $this->runs()));
    }

    public function loop(): AgentLoop
    {
        return $this->once('loop', function () {
            $loop = $this->buildLoop();
            $loop->setSkillsBlockProvider(fn (AgentContext $ctx) => $this->skills()->promptBlock((int) $ctx->project['id']));
            return $loop;
        });
    }

    private function buildLoop(): AgentLoop
    {
        return new AgentLoop(
            $this->app,
            $this->runs(),
            $this->messages(),
            $this->connections(),
            $this->providers(),
            $this->catalog(),
            new ToolDispatcher($this->app->db, $this->app->settings, $this->app->logger),
            new QuotaGuard($this->app->db, $this->app->settings),
            new UsageRecorder($this->app->db, $this->runs()),
            new PromptBuilder($this->app),
            new ContextWindow(),
            $this->notifier()
        );
    }

    public function worker(): AgentWorker
    {
        return $this->once('worker', fn () => new AgentWorker($this->app, $this->runs(), $this->loop(), $this->notifier()));
    }

    public function pump(): AgentPump
    {
        return $this->once('pump', fn () => new AgentPump($this->app, $this->worker(), $this->runs()));
    }

    public function events(): EventsBuilder
    {
        return $this->once('events', fn () => new EventsBuilder($this->app->db, $this->messages(), $this->runs()));
    }

    public function housekeeping(): Housekeeping
    {
        return $this->once('housekeeping', fn () => new Housekeeping($this->app->db, $this->app->settings));
    }
}
