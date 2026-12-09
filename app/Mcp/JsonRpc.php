<?php

declare(strict_types=1);

namespace Joseph\Mcp;

/**
 * Minimal JSON-RPC 2.0 envelope helpers. Batches are rejected — the
 * current MCP spec removed them.
 */
final class JsonRpc
{
    public const PARSE_ERROR = -32700;
    public const INVALID_REQUEST = -32600;
    public const METHOD_NOT_FOUND = -32601;
    public const INVALID_PARAMS = -32602;
    public const INTERNAL_ERROR = -32603;

    public static function parse(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || isset($decoded[0])) {
            throw new JsonRpcException(self::INVALID_REQUEST, 'Batched or malformed JSON-RPC request is not supported');
        }
        if (($decoded['jsonrpc'] ?? null) !== '2.0') {
            throw new JsonRpcException(self::INVALID_REQUEST, 'jsonrpc must be "2.0"');
        }
        if (!isset($decoded['method']) || !is_string($decoded['method'])) {
            throw new JsonRpcException(self::INVALID_REQUEST, 'method is required');
        }
        return $decoded;
    }

    public static function isNotification(array $message): bool
    {
        return !array_key_exists('id', $message);
    }

    public static function result(mixed $id, array $result): array
    {
        // An empty result must serialise as {} (e.g. ping), never [].
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result === [] ? new \stdClass() : $result];
    }

    public static function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }
}
