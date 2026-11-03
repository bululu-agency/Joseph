<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * HTML/JSON/redirect response builder with a uniform send() path.
 */
final class Response
{
    private array $headers = [];

    private function __construct(private int $status, private string $body)
    {
    }

    public static function html(string $body, int $status = 200): self
    {
        $r = new self($status, $body);
        $r->headers['Content-Type'] = 'text/html; charset=UTF-8';
        return $r;
    }

    public static function json(array $data, int $status = 200): self
    {
        $r = new self($status, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $r->headers['Content-Type'] = 'application/json; charset=UTF-8';
        return $r;
    }

    public static function redirect(string $url, int $status = 302): self
    {
        $r = new self($status, '');
        $r->headers['Location'] = $url;
        return $r;
    }

    public static function empty(int $status = 204): self
    {
        return new self($status, '');
    }

    public function withHeader(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $key => $value) {
            header($key . ': ' . $value);
        }
        echo $this->body;
    }
}
