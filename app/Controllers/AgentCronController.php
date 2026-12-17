<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\Response;

/** URL cron for hosts without CLI cron: GET /agent/cron?key=... */
final class AgentCronController extends Controller
{
    public function run(array $params): Response
    {
        $expected = (string) $this->app->settings->get('agent.cron_key', '');
        $given = (string) $this->request->get('key', '');
        if ($expected === '' || !hash_equals($expected, $given)) {
            return $this->json(['ok' => false, 'error' => 'Forbidden'], 403);
        }

        $this->app->settings->set('agent.cron_last_seen', time());
        $limit = (int) ini_get('max_execution_time');
        $budget = $limit > 0 ? max(5, min(25, $limit - 5)) : 25;
        $processed = $this->app->agent()->worker()->tick(null, $budget);
        $this->app->agent()->housekeeping()->runIfDue();

        return $this->json(['ok' => true, 'processed' => $processed]);
    }
}
