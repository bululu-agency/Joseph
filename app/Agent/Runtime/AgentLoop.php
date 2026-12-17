<?php

declare(strict_types=1);

namespace Joseph\Agent\Runtime;

use Joseph\Agent\AgentContext;
use Joseph\Agent\Config\ConnectionRepository;
use Joseph\Agent\Llm\ErrorClassifier;
use Joseph\Agent\Llm\LlmException;
use Joseph\Agent\Llm\LlmRequest;
use Joseph\Agent\Llm\LlmResponse;
use Joseph\Agent\Llm\ProviderFactory;
use Joseph\Agent\Tools\ToolCatalog;
use Joseph\Agent\Tools\ToolDispatcher;
use Joseph\App;

/**
 * The step machine. advance() performs exactly one step and reports what the worker should do next.
 */
final class AgentLoop
{
    public const CONTINUE = 'continue';
    public const YIELD = 'yield';
    public const DONE = 'done';

    /** @var null|callable(AgentContext): string */
    private $skillsBlock = null;

    public function __construct(
        private App $app,
        private RunRepository $runs,
        private MessageRepository $messages,
        private ConnectionRepository $connections,
        private ProviderFactory $providers,
        private ToolCatalog $catalog,
        private ToolDispatcher $dispatcher,
        private QuotaGuard $quota,
        private UsageRecorder $usage,
        private PromptBuilder $prompts,
        private ContextWindow $window,
        private RunNotifier $notifier
    ) {
    }

    public function setSkillsBlockProvider(callable $provider): void
    {
        $this->skillsBlock = $provider;
    }

    public function advance(int $runId, AgentContext $ctx, int $deadline): string
    {
        $run = $this->runs->find($runId);
        if ($run === null || $run['status'] !== 'running') {
            return self::YIELD;
        }
        $snapshot = $run['config_snapshot'];
        $sessionId = (int) $run['session_id'];
        $db = $this->app->db;

        $last = $this->messages->last($sessionId);
        $calls = [];
        if ($last !== null && $last['role'] === 'assistant') {
            $calls = $db->fetchAll('SELECT * FROM ' . $db->table('agent_tool_calls') . ' WHERE message_id = :m ORDER BY id', ['m' => $last['id']]);
        }

        if ((int) $run['cancel_requested'] === 1) {
            $this->closeCalls($run, $last, $calls, 'The run was cancelled by the user.');
            $this->runs->finish($runId, 'cancelled');
            return self::DONE;
        }

        if ($calls !== []) {
            return $this->advanceToolCalls($run, $ctx, $snapshot, $last, $calls);
        }
        if ($last === null || $last['role'] === 'assistant') {
            $this->runs->finish($runId, 'completed');
            $this->notifier->finished($run, 'completed');
            return self::DONE;
        }

        return $this->llmStep($run, $ctx, $snapshot, $deadline);
    }

    private function advanceToolCalls(array $run, AgentContext $ctx, array $snapshot, array $assistant, array $calls): string
    {
        $db = $this->app->db;
        $runId = (int) $run['id'];

        foreach ($calls as $call) {
            if ($call['status'] === 'running') {
                $db->update('agent_tool_calls', [
                    'status' => 'interrupted', 'result' => ToolDispatcher::INTERRUPTED_TEXT, 'is_error' => 1, 'finished_at' => date('Y-m-d H:i:s'),
                ], 'id = :id', ['id' => $call['id']]);
                return self::CONTINUE;
            }
        }
        foreach ($calls as $call) {
            if ($call['status'] === 'awaiting_approval') {
                $this->runs->release($runId, 'waiting_approval');
                return self::YIELD;
            }
        }
        foreach ($calls as $call) {
            if ($call['status'] === 'pending') {
                $this->runs->setPhase($runId, 'tool', $call['tool_name']);
                $this->catalog->build($ctx, $snapshot);
                $this->dispatcher->run($call, $this->catalog->find($call['tool_name']), $ctx);
                $this->runs->setPhase($runId, 'thinking');
                return self::CONTINUE;
            }
        }

        $blocks = [];
        foreach ($calls as $call) {
            $blocks[] = [
                'type' => 'tool_result',
                'tool_use_id' => $call['provider_call_id'],
                'content' => (string) ($call['result'] ?? ''),
                'is_error' => (bool) $call['is_error'],
            ];
        }
        $this->messages->append((int) $run['session_id'], $runId, 'tool', $blocks);
        return self::CONTINUE;
    }

    private function llmStep(array $run, AgentContext $ctx, array $snapshot, int $deadline): string
    {
        $runId = (int) $run['id'];
        $sessionId = (int) $run['session_id'];

        if ((int) $run['step_count'] >= (int) $snapshot['max_steps']) {
            $this->runs->finish($runId, 'completed', ['notice' => 'step_limit']);
            $this->notifier->finished($run, 'completed');
            return self::DONE;
        }
        if ($deadline - time() < 10) {
            $this->runs->release($runId, 'queued');
            return self::YIELD;
        }

        try {
            $this->quota->assertCanCall($snapshot, (int) $run['user_id'], (int) $run['project_id']);
        } catch (QuotaExceeded $e) {
            return $this->fail($run, 'quota_exceeded', 'The token quota has been reached.', $e->getMessage(), $e->meta());
        }

        $conn = $snapshot['connection_id'] ? $this->safeConnection((int) $snapshot['connection_id']) : null;
        if ($conn === null) {
            return $this->fail($run, 'not_configured', 'The assistant is not configured correctly. Ask an administrator.', 'Connection missing, inactive or undecryptable');
        }
        $provider = $this->providers->make($conn);
        $this->runs->heartbeat($runId, (string) $run['locked_by'], (int) $conn['timeout_sec'] + 60);
        $this->runs->setPhase($runId, 'thinking');

        $this->catalog->build($ctx, $snapshot);
        $prompt = $this->prompts->build($ctx, $snapshot, $this->skillsBlock ? ($this->skillsBlock)($ctx) : '');
        $tools = $this->catalog->definitions();
        $model = (string) $snapshot['model'];
        $rows = $this->messages->sinceRollover($sessionId);
        $reqMessages = $this->window->toRequestMessages($rows, $model);

        $limit = (int) $this->app->settings->get('agent.context_token_limit', 120000);
        $forced = !empty($run['error_meta']['force_rollover']);
        $last = end($rows);
        if (($forced || $this->window->estimateTokens($reqMessages, $prompt['stable'], $tools) > $limit)
            && $last !== false && $last['role'] === 'user' && count($rows) > 1) {
            try {
                $this->rollover($run, $provider, $model, $rows);
            } catch (LlmException $e) {
                return $this->handleLlmError($run, $conn, $model, $e);
            }
            $this->runs->update($runId, ['error_meta' => null]);
            return self::CONTINUE;
        }

        $request = new LlmRequest($model, $prompt['stable'], $prompt['dynamic'], $reqMessages, $tools, (int) $snapshot['max_output_tokens'], (string) $snapshot['effort']);

        try {
            $response = $provider->complete($request);
            if ($response->stopReason === 'max_tokens' && $response->toolUses() !== []) {
                $this->recordUsage($run, $conn, $model, $response->usage);
                $response = $provider->complete($request->withMaxTokens(min(64000, $request->maxTokens * 2)));
            }
        } catch (LlmException $e) {
            return $this->handleLlmError($run, $conn, $model, $e);
        }

        $this->recordUsage($run, $conn, $model, $response->usage);
        $this->runs->update($runId, ['step_count' => (int) $run['step_count'] + 1, 'retry_count' => 0, 'error_code' => null, 'error_message' => null, 'error_meta' => null]);
        return $this->storeResponse($run, $snapshot, $response, $model);
    }

    private function storeResponse(array $run, array $snapshot, LlmResponse $response, string $model): string
    {
        $runId = (int) $run['id'];
        $blocks = $response->blocks;
        $uses = $response->toolUses();

        if ($blocks === []) {
            $this->runs->finish($runId, 'completed', ['notice' => $response->stopReason === 'refusal' ? 'refused' : null]);
            $this->notifier->finished($run, 'completed');
            return self::DONE;
        }

        if ($response->rawAssistantContent === null) {
            $blocks = $this->uniqueCallIds($runId, $blocks);
            $uses = array_values(array_filter($blocks, static fn (array $b) => $b['type'] === 'tool_use'));
        }

        $msg = $this->messages->append((int) $run['session_id'], $runId, 'assistant', $blocks, $response->rawAssistantContent, $model);

        $policy = (string) $snapshot['approval_policy'];
        foreach ($uses as $use) {
            $tool = $this->catalog->find($use['name']);
            $invalid = $use['invalid_input'] ?? null;
            $needsApproval = $tool !== null && $invalid === null && $this->dispatcher->needsApproval($tool, $policy);
            $this->app->db->insert('agent_tool_calls', [
                'run_id' => $runId,
                'message_id' => $msg['id'],
                'provider_call_id' => mb_substr((string) $use['id'], 0, 100),
                'tool_name' => mb_substr((string) $use['name'], 0, 100),
                'source' => $tool?->source() ?? 'internal',
                'arguments' => json_encode($use['input'] === [] ? new \stdClass() : $use['input'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status' => $invalid !== null ? 'failed' : ($needsApproval ? 'awaiting_approval' : 'pending'),
                'mutates' => $tool?->mutates() ? 1 : 0,
                'result' => $invalid,
                'is_error' => $invalid !== null ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if ($uses !== [] && $response->stopReason === 'tool_use') {
            return self::CONTINUE;
        }

        $notice = match ($response->stopReason) {
            'max_tokens' => 'truncated',
            'refusal' => 'refused',
            default => null,
        };
        if ($uses !== []) {
            $this->closeCalls($run, $this->messages->find($msg['id']), $this->app->db->fetchAll(
                'SELECT * FROM ' . $this->app->db->table('agent_tool_calls') . ' WHERE message_id = :m ORDER BY id',
                ['m' => $msg['id']]
            ), 'The response was cut off before this tool could run.');
        }
        $this->runs->finish($runId, 'completed', ['notice' => $notice]);
        $this->notifier->finished($run, 'completed');
        return self::DONE;
    }

    /** Local models often reuse call ids such as "call_0"; make them unique per run. */
    private function uniqueCallIds(int $runId, array $blocks): array
    {
        $db = $this->app->db;
        $seen = [];
        foreach ($db->fetchAll('SELECT provider_call_id FROM ' . $db->table('agent_tool_calls') . ' WHERE run_id = :r', ['r' => $runId]) as $r) {
            $seen[$r['provider_call_id']] = true;
        }
        foreach ($blocks as &$b) {
            if ($b['type'] !== 'tool_use') {
                continue;
            }
            if ($b['id'] === '' || isset($seen[$b['id']])) {
                $b['id'] = 'call_' . bin2hex(random_bytes(6));
            }
            $seen[$b['id']] = true;
        }
        return $blocks;
    }

    /** Resolves every unfinished call and appends the tool message, keeping the transcript valid. */
    private function closeCalls(array $run, ?array $assistant, array $calls, string $text): void
    {
        if ($assistant === null || $calls === []) {
            return;
        }
        $db = $this->app->db;
        $blocks = [];
        foreach ($calls as $call) {
            if (in_array($call['status'], ['pending', 'awaiting_approval', 'running'], true)) {
                $db->update('agent_tool_calls', ['status' => 'denied', 'result' => $text, 'is_error' => 1, 'finished_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $call['id']]);
                $call['result'] = $text;
                $call['is_error'] = 1;
            }
            $blocks[] = ['type' => 'tool_result', 'tool_use_id' => $call['provider_call_id'], 'content' => (string) ($call['result'] ?? $text), 'is_error' => (bool) $call['is_error']];
        }
        $this->messages->append((int) $run['session_id'], (int) $run['id'], 'tool', $blocks);
    }

    private function handleLlmError(array $run, array $conn, string $model, LlmException $e): string
    {
        $runId = (int) $run['id'];
        $this->usage->record($runId, (int) $run['user_id'], (int) $run['project_id'], (int) $conn['id'], $model, [], true);

        if ($e->errorCode === 'context_too_long' && empty($run['error_meta']['force_rollover']) && empty($run['error_meta']['rolled_once'])) {
            $this->runs->update($runId, ['error_meta' => ['force_rollover' => true, 'rolled_once' => true]]);
            return self::CONTINUE;
        }

        $attempt = (int) $run['retry_count'] + 1;
        $delay = ErrorClassifier::retryDelay($e, $attempt, (int) $this->app->settings->get('agent.max_retries', 3));
        if ($delay !== null) {
            $this->runs->update($runId, [
                'retry_count' => $attempt,
                'error_code' => $e->errorCode,
                'error_message' => $e->getMessage(),
                'error_meta' => ['retry_in' => $delay, 'retry_at' => gmdate('Y-m-d\TH:i:s\Z', time() + $delay)],
            ]);
            $this->runs->release($runId, 'retry_wait', date('Y-m-d H:i:s', time() + $delay));
            return self::YIELD;
        }

        return $this->fail($run, $e->errorCode, $e->getMessage(), $e->detail, $e->retryAfterSec !== null ? ['retry_after' => $e->retryAfterSec] : null);
    }

    private function fail(array $run, string $code, string $message, string $detail, ?array $meta = null): string
    {
        $this->runs->finish((int) $run['id'], 'failed', [
            'error_code' => $code,
            'error_message' => mb_substr($message, 0, 500),
            'error_detail' => $detail,
            'error_meta' => $meta,
        ]);
        $this->notifier->finished($run, 'failed');
        return self::DONE;
    }

    private function recordUsage(array $run, array $conn, string $model, array $usage): void
    {
        $this->usage->record((int) $run['id'], (int) $run['user_id'], (int) $run['project_id'], (int) $conn['id'], $model, $usage);
    }

    private function safeConnection(int $id): ?array
    {
        try {
            $conn = $this->connections->withSecrets($id);
        } catch (\RuntimeException) {
            return null;
        }
        return $conn !== null && (int) $conn['is_active'] === 1 ? $conn : null;
    }

    /** Replace older history with a summary note, then re-append the pending user message after it. */
    private function rollover(array $run, \Joseph\Agent\Llm\LlmProvider $provider, string $model, array $rows): void
    {
        $sessionId = (int) $run['session_id'];
        $pending = array_pop($rows);
        $transcript = $this->window->transcript($rows);
        $summary = $provider->complete(new LlmRequest(
            $model,
            'You summarize conversations between a user and an in-app assistant so the conversation can continue with less context. '
            . 'Keep: the user goals, decisions, ids of records created or changed, open questions and pending work. Be concise and factual.',
            '',
            [['role' => 'user', 'content' => [['type' => 'text', 'text' => "Summarize this conversation:\n\n" . $transcript]]]],
            [],
            2000
        ));
        $this->usage->record((int) $run['id'], (int) $run['user_id'], (int) $run['project_id'], (int) ($run['config_snapshot']['connection_id'] ?? 0), $model, $summary->usage);

        $this->messages->append($sessionId, (int) $run['id'], 'system_note', [['type' => 'text', 'text' => $summary->text()]], null, $model, ['rollover' => true, 'hidden' => true]);
        $this->messages->append($sessionId, (int) $run['id'], 'user', $pending['content'], null, null, ['hidden' => true]);
    }
}
