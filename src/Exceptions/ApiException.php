<?php

declare(strict_types=1);

namespace AbdurRahaman\IndexNow\Exceptions;

class ApiException extends IndexNowException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?array $responseBody = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public static function connectionFailed(string $message, ?\Throwable $previous = null): self
    {
        return new self(
            "Failed to connect to the IndexNow API: {$message}",
            0,
            null,
            $previous
        );
    }

    public static function requestFailed(int $statusCode, string $message, ?array $body = null): self
    {
        return new self(
            "IndexNow API request failed with status {$statusCode}: {$message}",
            $statusCode,
            $body
        );
    }

    public static function invalidResponse(string $message): self
    {
        return new self("Invalid response received from IndexNow API: {$message}");
    }
}
