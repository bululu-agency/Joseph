<?php

declare(strict_types=1);

namespace Joseph\Services;

use Joseph\Core\Logger;

/**
 * In-process event dispatcher. TaskService et al. only ever say
 * $events->emit('task.moved', $payload); listeners (webhooks, email)
 * never need to know who raised the event.
 */
final class EventBus
{
    /** @var array<string, list<callable>> */
    private array $listeners = [];

    public function __construct(private Logger $logger)
    {
    }

    public function on(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function emit(string $event, array $payload): void
    {
        $handlers = array_merge($this->listeners[$event] ?? [], $this->listeners['*'] ?? []);
        foreach ($handlers as $listener) {
            try {
                $listener($event, $payload);
            } catch (\Throwable $e) {
                // A failing listener (e.g. a webhook target down) must never
                // break the request that triggered the event.
                $this->logger->exception($e);
            }
        }
    }
}
