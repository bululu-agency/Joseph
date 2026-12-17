<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\HttpException;
use Joseph\Core\Response;
use Joseph\Core\Session;

final class AgentController extends Controller
{
    public function state(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($projectId));
        $agent = $this->app->agent();
        $availability = $agent->resolver()->availability($projectId);
        $config = $agent->resolver()->resolve($projectId);

        $data = [
            'enabled' => $availability['enabled'],
            'reason' => $availability['reason'],
            'isAdmin' => $this->app->gate->isAdmin(),
            'canManageProject' => $this->app->gate->canManageProject($projectId),
            'approvalPolicy' => $config['approval_policy'],
            'sessions' => [],
            'activeSessionId' => null,
            'activeRun' => null,
            'sse' => false,
        ];
        if ($availability['enabled']) {
            $data['sessions'] = $agent->sessions()->listFor($this->userId(), $projectId);
            $latest = $agent->sessions()->latestFor($this->userId(), $projectId);
            if ($latest !== null) {
                $data['activeSessionId'] = (int) $latest['id'];
                $run = $agent->runs()->activeForSession((int) $latest['id']);
                $data['activeRun'] = $run === null ? null : ['id' => (int) $run['id'], 'status' => $run['status']];
            }
        }
        return $this->json($data);
    }

    public function createSession(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($projectId));
        $this->assertAvailable($projectId);
        return $this->json(['session' => $this->app->agent()->sessions()->create($this->userId(), $projectId)], 201);
    }

    public function archive(array $params): Response
    {
        $session = $this->app->agent()->sessions()->findOwned((int) $params['id'], $this->userId());
        $this->app->agent()->sessions()->archive((int) $session['id']);
        return $this->json(['archived' => true]);
    }

    public function postMessage(array $params): Response
    {
        $agent = $this->app->agent();
        $session = $agent->sessions()->findOwned((int) $params['id'], $this->userId());
        $this->app->gate->authorize($this->app->gate->canViewProject((int) $session['project_id']));

        $text = (string) $this->request->input('text', '');
        $run = $agent->sessions()->postUserMessage($session, $text);
        $agent->pump()->kick((int) $run['id']);

        return $this->json(['run' => ['id' => (int) $run['id'], 'status' => $run['status']]], 202);
    }

    public function events(array $params): Response
    {
        Session::release();
        $agent = $this->app->agent();
        $session = $agent->sessions()->findOwned((int) $params['id'], $this->userId());
        $after = max(0, (int) $this->request->get('after', 0));

        $payload = $agent->events()->build($session, $after);
        $payload['toolStatuses'] = $agent->events()->toolStatuses((int) $session['id']);
        $agent->pump()->kickIfRunnable($agent->runs()->activeForSession((int) $session['id']));

        return $this->json($payload);
    }

    public function cancel(array $params): Response
    {
        $run = $this->ownedRun((int) $params['id']);
        $agent = $this->app->agent();
        $agent->sessions()->cancel($run);
        $agent->pump()->kick((int) $run['id']);
        return $this->json(['status' => 'cancelling']);
    }

    public function decision(array $params): Response
    {
        $callId = (int) $params['id'];
        $call = $this->app->db->fetchOne('SELECT run_id FROM ' . $this->app->db->table('agent_tool_calls') . ' WHERE id = :id', ['id' => $callId]);
        if ($call === null) {
            throw new HttpException(404, 'Not found');
        }
        $run = $this->ownedRun((int) $call['run_id']);
        $agent = $this->app->agent();
        $agent->sessions()->decideApproval($run, $callId, (bool) $this->request->input('approve', false), $this->userId());
        $agent->pump()->kick((int) $run['id']);
        return $this->json(['ok' => true]);
    }

    public function retry(array $params): Response
    {
        $old = $this->ownedRun((int) $params['id']);
        $agent = $this->app->agent();
        if (!in_array($old['status'], ['failed', 'cancelled'], true)) {
            throw new HttpException(409, 'Only finished runs can be retried');
        }
        $session = $agent->sessions()->findOwned((int) $old['session_id'], $this->userId());
        if ($agent->runs()->activeForSession((int) $session['id']) !== null) {
            throw new HttpException(409, 'A response is already in progress');
        }
        $this->assertAvailable((int) $session['project_id']);
        $last = $agent->messages()->last((int) $session['id']);
        if ($last === null || $last['role'] === 'assistant') {
            throw new HttpException(409, 'Nothing to retry');
        }
        $runId = $agent->runs()->create((int) $session['id'], $this->userId(), (int) $session['project_id'], $agent->resolver()->resolve((int) $session['project_id']));
        $agent->pump()->kick($runId);
        return $this->json(['run' => ['id' => $runId, 'status' => 'queued']], 202);
    }

    private function ownedRun(int $runId): array
    {
        $run = $this->app->agent()->runs()->find($runId);
        if ($run === null || (int) $run['user_id'] !== $this->userId()) {
            throw new HttpException(404, 'Not found');
        }
        return $run;
    }

    private function assertAvailable(int $projectId): void
    {
        $a = $this->app->agent()->resolver()->availability($projectId);
        if (!$a['enabled']) {
            throw new HttpException(409, 'Assistant unavailable: ' . $a['reason']);
        }
    }
}
