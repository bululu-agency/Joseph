<?php

declare(strict_types=1);

namespace Joseph\Agent\Tools;

use Joseph\Agent\AgentContext;
use Joseph\Core\Database;
use Joseph\Core\Logger;
use Joseph\Services\SettingsService;

final class ToolDispatcher
{
    public const INTERRUPTED_TEXT = 'The previous attempt was interrupted and its outcome is unknown. Check the current state before retrying.';

    public function __construct(private Database $db, private SettingsService $settings, private Logger $logger)
    {
    }

    public function needsApproval(AgentTool $tool, string $policy): bool
    {
        if ($policy === 'never') {
            return false;
        }
        if ($tool->source() === 'internal') {
            return $policy === 'all_writes' ? $tool->mutates() : $tool->destructive();
        }
        if ($policy === 'all_writes' && $tool->mutates()) {
            return true;
        }
        return match ($tool->approvalMode()) {
            'always' => true,
            'writes' => $tool->mutates(),
            default => false,
        };
    }

    /** Executes a pending tool call row and stores the outcome. Returns true when state changed the board. */
    public function run(array $call, ?AgentTool $tool, AgentContext $ctx): bool
    {
        $id = (int) $call['id'];
        $started = microtime(true);
        $this->db->update('agent_tool_calls', ['status' => 'running', 'started_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);

        $isError = false;
        $mutated = false;
        $text = '';

        try {
            if ($tool === null) {
                $isError = true;
                $text = 'Unknown tool: ' . $call['tool_name'];
            } else {
                $args = json_decode((string) $call['arguments'], true);
                if (!is_array($args)) {
                    $isError = true;
                    $text = 'Invalid JSON arguments';
                } else {
                    $result = $tool->execute($args, $ctx);
                    $text = $result['text'];
                    $isError = $result['isError'];
                    $mutated = $tool->mutates() && !$isError;
                }
            }
        } catch (\Joseph\Core\HttpException|\RuntimeException $e) {
            $isError = true;
            $text = $e->getMessage();
        } catch (\Throwable $e) {
            $isError = true;
            $text = 'Internal error while running the tool.';
            $this->logger->exception($e);
        }

        $max = (int) $this->settings->get('agent.tool_result_max_chars', 20000);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, $max) . "\n[truncated: output exceeded {$max} characters]";
        }

        $this->db->update('agent_tool_calls', [
            'status' => $isError ? 'failed' : 'succeeded',
            'result' => $text,
            'is_error' => $isError ? 1 : 0,
            'finished_at' => date('Y-m-d H:i:s'),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ], 'id = :id', ['id' => $id]);

        return $mutated;
    }
}
