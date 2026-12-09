<?php

declare(strict_types=1);

namespace Joseph\Mcp;

use Joseph\App;
use Joseph\Mcp\Tools\AddComment;
use Joseph\Mcp\Tools\AssignTask;
use Joseph\Mcp\Tools\CreateColumn;
use Joseph\Mcp\Tools\CreateContact;
use Joseph\Mcp\Tools\CreateProject;
use Joseph\Mcp\Tools\CreateTask;
use Joseph\Mcp\Tools\DeleteColumn;
use Joseph\Mcp\Tools\DeleteTask;
use Joseph\Mcp\Tools\ListProperties;
use Joseph\Mcp\Tools\SetTaskProperty;
use Joseph\Mcp\Tools\UpdateColumn;
use Joseph\Mcp\Tools\UpdateProject;
use Joseph\Mcp\Tools\GetBoard;
use Joseph\Mcp\Tools\GetPipelineMetrics;
use Joseph\Mcp\Tools\GetTask;
use Joseph\Mcp\Tools\ListColumns;
use Joseph\Mcp\Tools\ListContacts;
use Joseph\Mcp\Tools\ListInteractions;
use Joseph\Mcp\Tools\ListMembers;
use Joseph\Mcp\Tools\ListProjects;
use Joseph\Mcp\Tools\LogInteraction;
use Joseph\Mcp\Tools\MoveTask;
use Joseph\Mcp\Tools\SearchTasks;
use Joseph\Mcp\Tools\UpdateTask;
use Joseph\Mcp\Tools\WhoAmI;

/**
 * Lists tools, validates input against each tool's JSON Schema, and
 * invokes the matching handler.
 */
final class ToolRegistry
{
    /** @var Tool[] */
    private array $tools;

    public function __construct(private App $app)
    {
        $this->tools = array_map(fn (string $class) => new $class($app), [
            WhoAmI::class,
            ListProjects::class,
            GetBoard::class,
            ListColumns::class,
            SearchTasks::class,
            GetTask::class,
            ListMembers::class,
            CreateTask::class,
            UpdateTask::class,
            MoveTask::class,
            AssignTask::class,
            AddComment::class,
            CreateColumn::class,
            ListContacts::class,
            CreateContact::class,
            LogInteraction::class,
            ListInteractions::class,
            GetPipelineMetrics::class,
            DeleteTask::class,
            UpdateColumn::class,
            DeleteColumn::class,
            CreateProject::class,
            UpdateProject::class,
            ListProperties::class,
            SetTaskProperty::class,
        ]);
    }

    public function all(McpContext $ctx): array
    {
        $out = [];
        foreach ($this->tools as $tool) {
            if (!$ctx->hasScope($tool->requiredScope())) {
                continue;
            }
            $out[] = [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'inputSchema' => $tool->inputSchema(),
                'annotations' => $tool->annotations(),
            ];
        }
        return $out;
    }

    public function call(string $name, array $args, McpContext $ctx): array
    {
        $tool = $this->find($name);
        if ($tool === null) {
            throw new JsonRpcException(JsonRpc::METHOD_NOT_FOUND, "Unknown tool: {$name}");
        }
        if (!$ctx->hasScope($tool->requiredScope())) {
            return ['isError' => true, 'content' => [['type' => 'text', 'text' => "This token does not have the '{$tool->requiredScope()}' scope."]]];
        }

        $this->validate($tool, $args);

        try {
            $result = $tool->handle($args, $ctx);
            $content = [['type' => 'text', 'text' => $result['text']]];
            if (!empty($result['data'])) {
                $content[] = ['type' => 'text', 'text' => json_encode($result['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
            }
            return ['isError' => false, 'content' => $content, '_meta' => ['tool' => $name]];
        } catch (\Throwable $e) {
            return [
                'isError' => true,
                'content' => [['type' => 'text', 'text' => $e->getMessage()]],
                '_meta' => ['tool' => $name, 'error' => true],
            ];
        }
    }

    private function find(string $name): ?Tool
    {
        foreach ($this->tools as $tool) {
            if ($tool->name() === $name) {
                return $tool;
            }
        }
        return null;
    }

    private function validate(Tool $tool, array $args): void
    {
        $schema = $tool->inputSchema();
        foreach ($schema['required'] ?? [] as $field) {
            if (!array_key_exists($field, $args)) {
                throw new JsonRpcException(JsonRpc::INVALID_PARAMS, "Missing required argument: {$field}");
            }
        }
    }
}
