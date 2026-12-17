<?php

declare(strict_types=1);

namespace Joseph\Agent\Skills;

use Joseph\Agent\AgentContext;
use Joseph\Agent\Tools\AgentTool;
use Joseph\Services\HttpClient;

final class SkillHttpTool implements AgentTool
{
    private string $name;

    /** @param callable(): string $secret */
    public function __construct(string $slug, private array $def, private HttpClient $http, private $secret)
    {
        $slugPart = str_replace('-', '_', $slug);
        $this->name = substr('skill_' . $slugPart . '_' . $def['name'], 0, 64);
    }

    public function name(): string { return $this->name; }
    public function description(): string { return (string) $this->def['description']; }
    public function inputSchema(): array { return (array) json_decode(json_encode($this->def['input_schema']), true); }
    public function mutates(): bool { return (bool) $this->def['mutates']; }
    public function destructive(): bool { return false; }
    public function source(): string { return 'skill'; }
    public function approvalMode(): string { return 'writes'; }

    public function execute(array $args, AgentContext $ctx): array
    {
        $url = (string) $this->def['url'];
        foreach ($args as $key => $value) {
            if (is_scalar($value) && str_contains($url, '{' . $key . '}')) {
                $url = str_replace('{' . $key . '}', rawurlencode((string) $value), $url);
                unset($args[$key]);
            }
        }
        if (preg_match('/\{\w+\}/', $url)) {
            return ['text' => 'Missing URL arguments for this tool.', 'isError' => true];
        }

        $headers = ['accept' => 'application/json'];
        $secret = ($this->secret)();
        if ($secret !== '') {
            $headers['X-Joseph-Skill-Secret'] = $secret;
        }

        $body = null;
        if ($this->def['method'] === 'GET') {
            if ($args !== []) {
                $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($args);
            }
        } else {
            $body = json_encode($args === [] ? new \stdClass() : $args, JSON_UNESCAPED_UNICODE);
            $headers['content-type'] = 'application/json';
        }

        $resp = $this->http->request((string) $this->def['method'], $url, $body, $headers, 15, false);
        if ($resp['status'] === null) {
            return ['text' => 'Request failed: ' . ($resp['error'] ?? 'unknown error'), 'isError' => true];
        }
        return ['text' => 'HTTP ' . $resp['status'] . "\n" . mb_substr($resp['body'], 0, 20000), 'isError' => !$resp['ok']];
    }
}
