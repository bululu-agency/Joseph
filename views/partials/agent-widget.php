<?php
/**
 * Mounts the AI assistant bubble on project pages.
 *
 * @var int   $agentProjectId
 * @var array $agentProject   {name, type}
 */
?>
<div data-island="AgentWidget" data-props="<?= e(json_encode([
    'projectId' => (int) $agentProjectId,
    'projectType' => (string) ($agentProject['type'] ?? 'task'),
    'projectName' => (string) ($agentProject['name'] ?? ''),
], JSON_UNESCAPED_UNICODE)) ?>"></div>
