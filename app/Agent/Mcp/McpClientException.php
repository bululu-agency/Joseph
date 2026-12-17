<?php

declare(strict_types=1);

namespace Joseph\Agent\Mcp;

final class McpClientException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message);
    }
}
