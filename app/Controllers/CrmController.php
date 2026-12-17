<?php

declare(strict_types=1);

namespace Joseph\Controllers;

use Joseph\Core\HttpException;
use Joseph\Core\Response;

final class CrmController extends Controller
{
    public function contacts(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($projectId));
        $query = (string) $this->request->get('q', '');
        return $this->json(['contacts' => $this->app->crm->contacts($projectId, $query)]);
    }

    public function storeContact(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));

        $name = trim((string) $this->request->input('name', ''));
        if ($name === '') {
            return $this->jsonError(t('crm.contact_name_required'), 422);
        }

        $contact = $this->app->crm->createContact($projectId, $this->userId(), $this->request->all());
        return $this->json(['contact' => $contact]);
    }

    public function updateContact(array $params): Response
    {
        $contact = $this->app->crm->findContact((int) $params['id']);
        if ($contact === null) {
            throw new HttpException(404, t('crm.contact_not_found'));
        }
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $contact['project_id']));
        return $this->json(['contact' => $this->app->crm->updateContact((int) $contact['id'], $this->request->all())]);
    }

    public function interactions(array $params): Response
    {
        $taskId = (int) $params['id'];
        $task = $this->app->tasks->find($taskId);
        $this->app->gate->authorize($this->app->gate->canViewProject((int) $task['project_id']));
        return $this->json(['interactions' => $this->app->crm->interactions($taskId)]);
    }

    public function storeInteraction(array $params): Response
    {
        $taskId = (int) $params['id'];
        $task = $this->app->tasks->find($taskId);
        $this->app->gate->authorize($this->app->gate->canEditProject((int) $task['project_id']));

        $interaction = $this->app->crm->logInteraction($taskId, $this->userId(), $this->request->all());
        return $this->json(['interaction' => $interaction]);
    }

    public function updateInteraction(array $params): Response
    {
        $id = (int) $params['id'];
        $this->authorizeInteraction($id);
        $interaction = $this->app->crm->updateInteraction($id, $this->request->all());
        return $this->json(['interaction' => $interaction]);
    }

    public function deleteInteraction(array $params): Response
    {
        $id = (int) $params['id'];
        $this->authorizeInteraction($id);
        $this->app->crm->deleteInteraction($id);
        return $this->json(['deleted' => true]);
    }

    public function metrics(array $params): Response
    {
        $projectId = (int) $params['id'];
        $this->app->gate->authorize($this->app->gate->canViewProject($projectId));
        return $this->json($this->app->crm->pipelineMetrics($projectId));
    }

    private function authorizeInteraction(int $id): void
    {
        $projectId = $this->app->crm->interactionProjectId($id);
        if ($projectId === null) {
            throw new HttpException(404, t('crm.interaction_not_found'));
        }
        $this->app->gate->authorize($this->app->gate->canEditProject($projectId));
    }
}
