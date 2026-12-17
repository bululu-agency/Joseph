<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Agent\AgentContext;
use Joseph\App;

final class AgentWorker
{
    public function __construct(private App $app, private RunRepository $runs, private AgentLoop $loop, private RunNotifier $notifier)
    {
    }

    /**
     * Processes runnable runs until the time budget is spent.
     * With $runId, only that run is attempted. Returns the number of runs touched.
     */
    public function tick(?int $runId, int $budgetSec): int
    {
        @set_time_limit($budgetSec + 120);
        $deadline = time() + $budgetSec;
        $worker = bin2hex(random_bytes(8));
        $processed = 0;

        while (time() < $deadline) {
            $lease = max(30, $deadline - time()) + 90;
            if ($runId !== null) {
                $run = $this->runs->claim($runId, $worker, $lease) ? $this->runs->find($runId) : null;
            } else {
                $run = $this->runs->claimNext($worker, $lease);
            }
            if ($run === null) {
                break;
            }
            $this->process($run, $worker, $deadline);
            $processed++;
            if ($runId !== null) {
                break;
            }
        }
        return $processed;
    }

    private function process(array $run, string $worker, int $deadline): void
    {
        $id = (int) $run['id'];
        $ctx = AgentContext::forRun($this->app, $run);
        if ($ctx === null) {
            $this->runs->finish($id, 'failed', [
                'error_code' => 'access_revoked',
                'error_message' => 'You no longer have access to this project or your account was disabled.',
            ]);
            $this->notifier->finished($run, 'failed');
            return;
        }

        try {
            while (true) {
                $result = $this->loop->advance($id, $ctx, $deadline);
                if ($result !== AgentLoop::CONTINUE) {
                    return;
                }
                if (time() >= $deadline) {
                    $this->runs->release($id, 'queued');
                    return;
                }
                $this->runs->heartbeat($id, $worker, max(30, $deadline - time()) + 90);
            }
        } catch (\Throwable $e) {
            $this->app->logger->exception($e);
            $fresh = $this->runs->find($id);
            if ($fresh !== null && in_array($fresh['status'], RunRepository::ACTIVE, true)) {
                $this->runs->finish($id, 'failed', [
                    'error_code' => 'internal_error',
                    'error_message' => 'An unexpected error stopped the assistant.',
                    'error_detail' => mb_substr($e->getMessage(), 0, 1000),
                ]);
                $this->notifier->finished($run, 'failed');
            }
        }
    }
}
