<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Domain exception carrying an HTTP status code and optional structured data payload.
 */
class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 400,
        private readonly mixed $data = null
    ) {
        parent::__construct($message, $statusCode);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getData(): mixed
    {
        return $this->data;
    }
}
