<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;
use Joseph\Services\SettingsService;

final class Housekeeping
{
    public function __construct(private Database $db, private SettingsService $settings)
    {
    }

    /** Prunes old sessions at most once an hour. */
    public function runIfDue(): void
    {
        $last = (int) $this->settings->get('agent.housekeeping_at', 0);
        if (time() - $last < 3600) {
            return;
        }
        $this->settings->set('agent.housekeeping_at', time());

        $this->db->delete('agent_usage', 'usage_date < :d', ['d' => date('Y-m-d', time() - 400 * 86400)]);

        $days = (int) $this->settings->get('agent.retention_days', 180);
        if ($days > 0) {
            $this->db->delete(
                'agent_sessions',
                'updated_at < :cutoff',
                ['cutoff' => date('Y-m-d H:i:s', time() - $days * 86400)]
            );
        }
    }
}
