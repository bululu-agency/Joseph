<?php

declare(strict_types=1);

namespace Joseph\Core;

/**
 * Carries an HTTP status code so the front controller can render the
 * right error page / JSON body without each controller doing it by hand.
 */
class HttpException extends \RuntimeException
{
    private array $fields;

    public function __construct(int $status, string $message = '', array $fields = [])
    {
        parent::__construct($message !== '' ? $message : self::defaultMessage($status), $status);
        $this->fields = $fields;
    }

    public function status(): int
    {
        return $this->getCode();
    }

    public function fields(): array
    {
        return $this->fields;
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request',
            401 => 'Authentication required',
            403 => 'Forbidden',
            404 => 'Not found',
            419 => 'Your session expired, please try again',
            422 => 'Validation failed',
            429 => 'Too many requests',
            default => 'Server error',
        };
    }
}
