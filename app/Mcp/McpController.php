<?php

declare(strict_types=1);

namespace Joseph\Mcp;

use Joseph\Controllers\Controller;
use Joseph\Core\HttpException;
use Joseph\Core\Response;

/**
 * The single MCP endpoint (§17.2, §17.6). Stateless Streamable HTTP:
 * every request gets exactly one JSON response, never an SSE stream, and
 * no session is ever issued.
 */
final class McpController extends Controller
{
    private const SUPPORTED_VERSIONS = ['2025-06-18', '2025-03-26'];

    public function handle(array $params): Response
    {
        $start = microtime(true);
        $ctx = null;
        $method = 'unknown';
        $tool = null;
        $message = [];

        try {
            if (!(bool) $this->app->settings->get('mcp.enabled', false)) {
                throw new HttpException(404, 'Not found');
            }
            if (!$this->request->isSecure() && !$this->request->isLoopbackHost() && !(bool) \Joseph\Core\Config::get('app.debug', false)) {
                throw new HttpException(403, 'MCP requires HTTPS');
            }

            $origin = $this->request->header('Origin');
            if ($origin !== null && rtrim($origin, '/') !== rtrim((string) \Joseph\Core\Config::get('app.url', ''), '/')) {
                throw new HttpException(403, 'Origin not allowed');
            }

            $protocolVersion = $this->request->header('MCP-Protocol-Version') ?? '2025-03-26';
            if (!in_array($protocolVersion, self::SUPPORTED_VERSIONS, true)) {
                throw new HttpException(400, 'Unsupported MCP-Protocol-Version');
            }

            $auth = new McpAuth($this->app->db);
            $ctx = $auth->resolve($this->request);

            $limiter = new RateLimiter($this->app->storageDir . '/cache');
            $wait = $limiter->hit((int) $ctx->tokenId, (int) $this->app->settings->get('mcp.rate_limit_per_minute', 120));
            if ($wait !== null) {
                return Response::json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32000, 'message' => 'Rate limit exceeded']], 429)
                    ->withHeader('Retry-After', (string) $wait);
            }

            $raw = $this->request->rawBody();
            if (strlen($raw) > 1_000_000) {
                throw new HttpException(413, 'Request body too large');
            }

            $message = JsonRpc::parse($raw);
            $method = $message['method'];
            $id = $message['id'] ?? null;

            if (JsonRpc::isNotification($message)) {
                $this->logRequest($ctx, $method, null, 'ok', $start);
                return Response::empty(202);
            }

            // Run every service call as this token's user, exactly like a
            // normal logged-in request — Gate, EventBus listeners, and
            // attribution all behave identically to the browser.
            $this->app->auth->setUser($ctx->user);

            $server = new McpServer($this->app);
            $tool = $server->toolName($method, $message['params'] ?? []);
            $result = $server->handle($method, $message['params'] ?? [], $ctx);

            $outcome = (is_array($result) && !empty($result['isError'])) ? 'tool_error' : 'ok';
            $this->logRequest($ctx, $method, $tool, $outcome, $start);

            return Response::json(JsonRpc::result($id, $result));
        } catch (JsonRpcException $e) {
            $this->logRequest($ctx, $method, $tool, 'protocol_error', $start, $e->getMessage());
            return Response::json(JsonRpc::error($message['id'] ?? null, $e->rpcCode(), $e->getMessage()));
        } catch (HttpException $e) {
            $outcome = $e->status() === 401 ? 'auth_error' : 'protocol_error';
            $this->logRequest($ctx, $method, $tool, $outcome, $start, $e->getMessage());
            $body = ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32000, 'message' => $e->getMessage()]];
            $response = Response::json($body, $e->status());
            if ($e->status() === 401) {
                $response = $response->withHeader('WWW-Authenticate', 'Bearer realm="Joseph MCP"');
            }
            return $response;
        } catch (\Throwable $e) {
            $this->app->logger->exception($e);
            $this->logRequest($ctx, $method, $tool, 'server_error', $start, $e->getMessage());
            return Response::json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => JsonRpc::INTERNAL_ERROR, 'message' => 'Internal error']], 500);
        }
    }

    public function methodNotAllowed(array $params): Response
    {
        return Response::json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32601, 'message' => 'Method not allowed']], 405);
    }

    private function logRequest(?McpContext $ctx, string $method, ?string $tool, string $outcome, float $start, ?string $error = null): void
    {
        $logger = new McpLogger($this->app->db, (bool) $this->app->settings->get('mcp.log_bodies', false));
        $logger->record($ctx, $method, $tool, $outcome, (int) ((microtime(true) - $start) * 1000), [
            'ip' => $this->request->ip(),
            'error' => $error,
        ]);
    }
}
