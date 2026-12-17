<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Core\Database;
use Joseph\Services\SettingsService;

final class QuotaGuard
{
    public function __construct(private Database $db, private SettingsService $settings)
    {
    }

    /** @throws QuotaExceeded */
    public function assertCanCall(array $snapshot, int $userId, int $projectId): void
    {
        $today = gmdate('Y-m-d');
        $monthStart = gmdate('Y-m-01');
        $tomorrow = gmdate('Y-m-d\T00:00:00\Z', time() + 86400);
        $nextMonth = gmdate('Y-m-01\T00:00:00\Z', strtotime('first day of next month'));

        $dailyUser = (int) ($snapshot['daily_user_token_limit'] ?? 0);
        if ($dailyUser > 0) {
            $used = $this->sum('user_id = :u AND usage_date = :d', ['u' => $userId, 'd' => $today]);
            if ($used >= $dailyUser) {
                throw new QuotaExceeded('user_daily', $dailyUser, $used, $tomorrow);
            }
        }

        $monthlyProject = (int) ($snapshot['monthly_project_token_limit'] ?? 0);
        if ($monthlyProject > 0) {
            $used = $this->sum('project_id = :p AND usage_date >= :m', ['p' => $projectId, 'm' => $monthStart]);
            if ($used >= $monthlyProject) {
                throw new QuotaExceeded('project_monthly', $monthlyProject, $used, $nextMonth);
            }
        }

        $global = (int) $this->settings->get('agent.global_monthly_token_limit', 0);
        if ($global > 0) {
            $used = $this->sum('usage_date >= :m', ['m' => $monthStart]);
            if ($used >= $global) {
                throw new QuotaExceeded('global_monthly', $global, $used, $nextMonth);
            }
        }
    }

    private function sum(string $where, array $params): int
    {
        return (int) $this->db->fetchColumn(
            'SELECT COALESCE(SUM(input_tokens + output_tokens), 0) FROM ' . $this->db->table('agent_usage') . ' WHERE ' . $where,
            $params
        );
    }
}
