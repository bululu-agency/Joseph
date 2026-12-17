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
use Joseph\Mcp\Tools\GetContact;
use Joseph\Mcp\Tools\UpdateContact;
use Joseph\Mcp\Tools\UpdateInteraction;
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
            GetContact::class,
            UpdateContact::class,
            UpdateInteraction::class,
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

    /** @return Tool[] */
    public function allTools(): array
    {
        return $this->tools;
    }

    public function find(string $name): ?Tool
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
        $errors = $this->validateArgs($tool, $args);
        if ($errors !== []) {
            throw new JsonRpcException(JsonRpc::INVALID_PARAMS, implode('; ', $errors));
        }
    }

    /** @return string[] human-readable problems; empty when valid */
    public function validateArgs(Tool $tool, array $args): array
    {
        $schema = $tool->inputSchema();
        $props = $schema['properties'] ?? [];
        $errors = [];

        foreach ($schema['required'] ?? [] as $field) {
            if (!array_key_exists($field, $args)) {
                $errors[] = "Missing required argument: {$field}";
            }
        }

        foreach ($args as $key => $value) {
            if (!isset($props[$key])) {
                if (($schema['additionalProperties'] ?? true) === false) {
                    $errors[] = "Unknown argument: {$key}";
                }
                continue;
            }
            $def = $props[$key];
            if ($value === null && !$this->allowsType($def, 'null')) {
                if (in_array($key, $schema['required'] ?? [], true)) {
                    $errors[] = "{$key} must not be null";
                }
                continue;
            }
            $typeError = $this->checkType($key, $value, $def);
            if ($typeError !== null) {
                $errors[] = $typeError;
                continue;
            }
            if (isset($def['enum']) && !in_array($value, $def['enum'], true)) {
                $errors[] = "{$key} must be one of: " . implode(', ', array_map('strval', $def['enum']));
            }
        }

        return $errors;
    }

    private function allowsType(array $def, string $type): bool
    {
        return in_array($type, (array) ($def['type'] ?? []), true);
    }

    private function checkType(string $key, mixed $value, array $def): ?string
    {
        $types = (array) ($def['type'] ?? []);
        if ($types === []) {
            return null;
        }
        foreach ($types as $type) {
            $ok = match ($type) {
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'string' => is_string($value),
                'boolean' => is_bool($value),
                'array' => is_array($value) && array_is_list($value),
                'object' => is_array($value),
                'null' => $value === null,
                default => true,
            };
            if ($ok) {
                return null;
            }
        }
        $article = in_array($types[0], ['integer', 'array', 'object'], true) ? 'an' : 'a';
        return "{$key} must be " . (count($types) > 1 ? 'one of ' : $article . ' ') . implode('/', $types);
    }
}
