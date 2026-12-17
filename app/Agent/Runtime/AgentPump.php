<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\App;

final class AgentPump
{
    public function __construct(private App $app, private AgentWorker $worker, private RunRepository $runs)
    {
    }

    public function canRunInline(): bool
    {
        return (string) $this->app->settings->get('agent.inline_worker', 'auto') !== 'off' && $this->app->canFinishRequest();
    }

    /** Schedules a tick after the HTTP response; a no-op where the host can't finish a request early. */
    public function kick(int $runId): void
    {
        if (!$this->canRunInline()) {
            return;
        }
        $budget = max(10, (int) $this->app->settings->get('agent.tick_budget_sec', 25));
        $this->app->defer(fn () => $this->worker->tick($runId, $budget));
    }

    /** Poll-driven continuation: resume a stalled run while someone is watching. */
    public function kickIfRunnable(?array $run): void
    {
        if ($run === null) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $leaseFree = $run['locked_until'] === null || $run['locked_until'] < $now;
        $due = $run['next_attempt_at'] === null || $run['next_attempt_at'] <= $now;
        $waiting = in_array($run['status'], ['queued', 'retry_wait'], true) && $due;
        $crashed = $run['status'] === 'running';
        if (($waiting || $crashed) && $leaseFree) {
            $this->kick((int) $run['id']);
        }
    }
}
