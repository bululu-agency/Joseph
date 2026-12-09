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
        if (!$this->isUrlSafe($url)) {
            return ['ok' => false, 'status' => null, 'body' => '', 'error' => 'URL is not allowed (private/loopback address)'];
        }

        if (function_exists('curl_init')) {
            return $this->postCurl($url, $body, $headers, $timeoutSec);
        }

        return $this->postStream($url, $body, $headers, $timeoutSec);
    }

    private function postCurl(string $url, string $body, array $headers, int $timeoutSec): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $this->formatHeaders($headers),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'status' => null, 'body' => '', 'error' => $error ?: 'Request failed'];
        }

        return ['ok' => $status >= 200 && $status < 300, 'status' => (int) $status, 'body' => (string) $response, 'error' => null];
    }

    private function postStream(string $url, string $body, array $headers, int $timeoutSec): array
    {
        $headerLines = implode("\r\n", $this->formatHeaders($headers));
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => $headerLines,
                'content' => $body,
                'timeout' => $timeoutSec,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        $status = null;
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }

        if ($response === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'error' => 'Request failed'];
        }

        return ['ok' => $status !== null && $status >= 200 && $status < 300, 'status' => $status, 'body' => $response, 'error' => null];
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
    public function isUrlSafe(string $url): bool
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }
        if (!in_array($parts['scheme'], ['http', 'https'], true)) {
            return false;
        }

        $host = $parts['host'];
        if ($this->allowPrivate) {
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
