<?php

declare(strict_types=1);

namespace Joseph\Services;

/**
 * Minimal HTTP POST client. Uses curl when available, falls back to
 * stream_context_create otherwise (some shared hosts lack curl).
 */
final class HttpClient
{
    /** Admin opt-in: let webhooks reach private/loopback addresses (self-hosted receivers). */
    private bool $allowPrivate = false;

    public function setAllowPrivate(bool $allow): void
    {
        $this->allowPrivate = $allow;
    }

    public function post(string $url, string $body, array $headers = [], int $timeoutSec = 5): array
    {
        return $this->request('POST', $url, $body, $headers, $timeoutSec);
    }

    /**
     * @return array{ok:bool,status:?int,headers:array<string,string>,body:string,error:?string,errno:int}
     */
    public function request(string $method, string $url, ?string $body = null, array $headers = [], int $timeoutSec = 30, ?bool $allowPrivate = null): array
    {
        if (!$this->isUrlSafe($url, $allowPrivate)) {
            return $this->fail('URL is not allowed (private/loopback address)');
        }

        $method = strtoupper($method);
        if (function_exists('curl_init')) {
            return $this->requestCurl($method, $url, $body, $headers, $timeoutSec);
        }

        return $this->requestStream($method, $url, $body, $headers, $timeoutSec);
    }

    private function fail(string $error, ?int $status = null, int $errno = 0, array $respHeaders = []): array
    {
        return ['ok' => false, 'status' => $status, 'headers' => $respHeaders, 'body' => '', 'error' => $error, 'errno' => $errno];
    }

    private function requestCurl(string $method, string $url, ?string $body, array $headers, int $timeoutSec): array
    {
        $maxBytes = 10 * 1024 * 1024;
        $respHeaders = [];
        $buffer = '';
        $tooBig = false;

        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $this->formatHeaders($headers),
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$respHeaders): int {
                $pos = strpos($line, ':');
                if ($pos !== false) {
                    $respHeaders[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$buffer, &$tooBig, $maxBytes): int {
                if (strlen($buffer) + strlen($chunk) > $maxBytes) {
                    $tooBig = true;
                    return 0;
                }
                $buffer .= $chunk;
                return strlen($chunk);
            },
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        if ($tooBig) {
            return $this->fail('Response too large', $status ?: null, $errno, $respHeaders);
        }
        if ($ok === false) {
            return $this->fail($error ?: 'Request failed', $status ?: null, $errno, $respHeaders);
        }

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'headers' => $respHeaders,
            'body' => $buffer,
            'error' => null,
            'errno' => 0,
        ];
    }

    private function requestStream(string $method, string $url, ?string $body, array $headers, int $timeoutSec): array
    {
        $http = [
            'method' => $method,
            'header' => implode("\r\n", $this->formatHeaders($headers)),
            'timeout' => $timeoutSec,
            'ignore_errors' => true,
        ];
        if ($body !== null) {
            $http['content'] = $body;
        }
        $context = stream_context_create([
            'http' => $http,
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $response = @file_get_contents($url, false, $context);
        $status = null;
        $respHeaders = [];
        foreach ($http_response_header ?? [] as $i => $line) {
            if ($i === 0) {
                if (preg_match('#\s(\d{3})\s#', $line, $m)) {
                    $status = (int) $m[1];
                }
                continue;
            }
            $pos = strpos($line, ':');
            if ($pos !== false) {
                $respHeaders[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
            }
        }

        if ($response === false) {
            return $this->fail('Request failed', $status, 0, $respHeaders);
        }

        return [
            'ok' => $status !== null && $status >= 200 && $status < 300,
            'status' => $status,
            'headers' => $respHeaders,
            'body' => $response,
            'error' => null,
            'errno' => 0,
        ];
    }

    private function formatHeaders(array $headers): array
    {
        $lines = [];
        foreach ($headers as $key => $value) {
            $lines[] = "$key: $value";
        }
        return $lines;
    }

    /**
     * Basic SSRF guard: refuse private, loopback, link-local addresses.
     */
    public function isUrlSafe(string $url, ?bool $allowPrivate = null): bool
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }
        if (!in_array($parts['scheme'], ['http', 'https'], true)) {
            return false;
        }

        $host = $parts['host'];
        if ($allowPrivate ?? $this->allowPrivate) {
            return true;
        }
        if (strtolower($host) === 'localhost') {
            return false;
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $resolved = @gethostbynamel($host);
            if ($resolved !== false) {
                $ips = $resolved;
            }
        }

        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
