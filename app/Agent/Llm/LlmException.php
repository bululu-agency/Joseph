<?php

declare(strict_types=1);

namespace Joseph\Agent\Llm;

final class LlmException extends \RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?int $retryAfterSec = null,
        public readonly ?int $httpStatus = null,
        public readonly string $detail = ''
    ) {
        parent::__construct($message);
    }
}
