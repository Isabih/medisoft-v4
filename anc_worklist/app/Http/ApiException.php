<?php

declare(strict_types=1);

namespace ANC\Http;

use RuntimeException;

/**
 * An error that is safe to show the client, carrying the HTTP status to send.
 * Anything else that escapes a handler is treated as a 500.
 */
class ApiException extends RuntimeException
{
    public function __construct(string $message, private int $status = 400)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    public static function notFound(string $message = 'Not found'): self
    {
        return new self($message, 404);
    }

    public static function badRequest(string $message): self
    {
        return new self($message, 422);
    }
}
