<?php

declare(strict_types=1);

namespace Joseph\Mcp;

final class JsonRpcException extends \RuntimeException
{
    public function __construct(private int $rpcCode, string $message)
    {
        parent::__construct($message);
    }

    public function rpcCode(): int
    {
        return $this->rpcCode;
    }
}
