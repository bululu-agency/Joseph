<?php

declare(strict_types=1);

/**
 * Operator diagnostic: php cli/agent-llm-check.php <connection_id> [model] [effort]
 * Runs one tool-use round trip against a configured connection.
 */

require __DIR__ . '/../app/Core/Autoloader.php';

use Joseph\Agent\Config\ConnectionRepository;
use Joseph\Agent\Llm\LlmException;
use Joseph\Agent\Llm\LlmRequest;
use Joseph\Agent\Llm\ProviderFactory;
use Joseph\Core\Autoloader;
use Joseph\Core\Config;
use Joseph\Core\Crypto;
use Joseph\Core\Database;
use Joseph\Services\HttpClient;

Autoloader::register(dirname(__DIR__));
Config::load(dirname(__DIR__) . '/config/config.php');

$id = (int) ($argv[1] ?? 0);
$model = $argv[2] ?? 'claude-sonnet-5-5';
$effort = $argv[3] ?? 'default';
if ($id <= 0) {
    fwrite(STDERR, "Usage: php cli/agent-llm-check.php <connection_id> [model] [effort]\n");
    exit(1);
}

$db = new Database((array) Config::get('db', []));
$repo = new ConnectionRepository($db, new Crypto((string) Config::get('app.key', '')));
$conn = $repo->withSecrets($id);
if ($conn === null) {
    fwrite(STDERR, "Connection not found.\n");
    exit(1);
}

$provider = (new ProviderFactory(new HttpClient(), ['name' => 'Joseph', 'url' => '']))->make($conn);
$tools = [[
    'name' => 'echo',
    'description' => 'Returns the given text unchanged.',
    'input_schema' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string']], 'required' => ['text'], 'additionalProperties' => false],
]];
$messages = [['role' => 'user', 'content' => [['type' => 'text', 'text' => 'Call the echo tool with the text "ping", then tell me what it returned.']]]];

try {
    for ($step = 1; $step <= 4; $step++) {
        $req = new LlmRequest($model, 'You are a test assistant. Use tools when asked.', '', $messages, $tools, 1024, $effort);
        $res = $provider->complete($req);
        echo "step {$step}: stop={$res->stopReason} usage=" . json_encode($res->usage) . "\n";
        if ($res->text() !== '') {
            echo "  text: " . $res->text() . "\n";
        }
        $messages[] = ['role' => 'assistant', 'content' => $res->blocks, 'raw' => $res->rawAssistantContent];
        if ($res->stopReason !== 'tool_use') {
            break;
        }
        $results = [];
        foreach ($res->toolUses() as $use) {
            echo "  tool_use: {$use['name']} " . json_encode($use['input']) . "\n";
            $results[] = ['type' => 'tool_result', 'tool_use_id' => $use['id'], 'content' => (string) ($use['input']['text'] ?? ''), 'is_error' => false];
        }
        $messages[] = ['role' => 'tool', 'content' => $results];
    }
} catch (LlmException $e) {
    echo "ERROR code={$e->errorCode} status=" . ($e->httpStatus ?? '-') . " retryAfter=" . ($e->retryAfterSec ?? '-') . "\n  {$e->getMessage()}\n  detail: {$e->detail}\n";
    exit(2);
}
