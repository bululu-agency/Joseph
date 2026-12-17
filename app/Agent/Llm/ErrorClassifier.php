<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

/**
 * Normalizes provider failures into LlmException codes (see the plan, §2.9).
 */
final class ErrorClassifier
{
    public static function fromHttp(array $resp): LlmException
    {
        $status = $resp['status'] ?? null;
        $errno = (int) ($resp['errno'] ?? 0);
        $body = (string) ($resp['body'] ?? '');
        $data = json_decode($body, true);
        $data = is_array($data) ? $data : [];
        $err = is_array($data['error'] ?? null) ? $data['error'] : [];
        $message = (string) ($err['message'] ?? (is_string($data['error'] ?? null) ? $data['error'] : ''));
        $type = (string) ($err['type'] ?? '');
        $code = (string) ($err['code'] ?? '');
        $detail = $message !== '' ? $message : (string) ($resp['error'] ?? mb_substr($body, 0, 300));
        $raw = $err['metadata']['raw'] ?? null;
        if ($raw !== null && $raw !== '') {
            $detail .= ' — ' . mb_substr(is_string($raw) ? $raw : (string) json_encode($raw), 0, 400);
        }
        $retryAfter = self::retryAfter($resp['headers'] ?? []);

        if ($status === null || $status === 0) {
            if ($errno === 28) {
                return new LlmException('timeout', 'The AI provider took too long to respond.', null, null, $detail);
            }
            return new LlmException('network', 'Could not reach the AI provider.', null, null, (string) ($resp['error'] ?? ''));
        }

        $lower = strtolower($message);
        if (str_contains($lower, 'credit balance is too low') || $code === 'insufficient_quota' || $type === 'insufficient_quota' || $status === 402) {
            return new LlmException('provider_quota', 'The AI provider account has run out of credit.', null, $status, $detail);
        }
        if (self::isContextTooLong($lower, $code)) {
            return new LlmException('context_too_long', 'The conversation is too long for the model.', null, $status, $detail);
        }

        return match (true) {
            $status === 429 => new LlmException('rate_limited', 'The AI provider is rate limiting requests.', $retryAfter, $status, $detail),
            $status === 401 || $status === 403 => new LlmException('auth_failed', 'The AI provider rejected the API key.', null, $status, $detail),
            $status === 404 || $code === 'model_not_found' => new LlmException('model_not_found', 'The selected model was not found.', null, $status, $detail),
            $status === 408 || $status === 504 => new LlmException('timeout', 'The AI provider took too long to respond.', null, $status, $detail),
            $status >= 500 || $type === 'overloaded_error' => new LlmException('provider_unavailable', 'The AI provider is temporarily unavailable.', $retryAfter, $status, $detail),
            default => new LlmException('invalid_request', 'The AI provider rejected the request.', null, $status, $detail),
        };
    }

    /** For OpenRouter-style errors delivered inside an HTTP 200 body. */
    public static function fromBodyError(array $data): LlmException
    {
        $err = is_array($data['error'] ?? null) ? $data['error'] : [];
        $status = (int) ($err['code'] ?? 0);
        return self::fromHttp([
            'status' => $status >= 400 ? $status : 500,
            'body' => json_encode($data),
            'headers' => [],
        ]);
    }

    /** Seconds to wait before retry number $attempt (1-based), or null when not retryable. */
    public static function retryDelay(LlmException $e, int $attempt, int $maxRetries): ?int
    {
        $limit = match ($e->errorCode) {
            'rate_limited', 'provider_unavailable' => $maxRetries,
            'timeout', 'network' => 1,
            default => 0,
        };
        if ($attempt > $limit) {
            return null;
        }
        if ($e->errorCode === 'rate_limited') {
            return $e->retryAfterSec ?? [20, 60, 120][min($attempt, 3) - 1];
        }
        if ($e->errorCode === 'provider_unavailable') {
            return $e->retryAfterSec ?? [10, 30, 90][min($attempt, 3) - 1];
        }
        return 5;
    }

    private static function isContextTooLong(string $lower, string $code): bool
    {
        return $code === 'context_length_exceeded'
            || str_contains($lower, 'prompt is too long')
            || str_contains($lower, 'maximum context length')
            || str_contains($lower, 'context length')
            || str_contains($lower, 'context_length_exceeded');
    }

    private static function retryAfter(array $headers): ?int
    {
        $value = $headers['retry-after'] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (ctype_digit(trim($value))) {
            return min(3600, (int) $value);
        }
        $ts = strtotime($value);
        return $ts === false ? null : min(3600, max(1, $ts - time()));
    }
}
